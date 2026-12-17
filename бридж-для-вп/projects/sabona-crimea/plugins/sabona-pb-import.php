<?php
/**
 * Plugin Name: Sabona PB Import (MVP)
 * Description: Excel/CSV новинок ПБ + отдельный импорт старого шаблона Стаса. Автомап колонок, фото с Яндекс.Диска / локальные имена.
 * Version: 0.7.2
 * Author: SHEER
 */

if (!defined('ABSPATH')) {
    exit;
}

// Excel readers (лежат рядом с плагином, без Plugin Name — WP их не активирует)
$sabona_pb_dir = dirname(__FILE__);
if (!class_exists('\\Shuchkin\\SimpleXLS') && file_exists($sabona_pb_dir . '/sabona-pb-lib-simplexls.php')) {
    require_once $sabona_pb_dir . '/sabona-pb-lib-simplexls.php';
}
if (!class_exists('\\Shuchkin\\SimpleXLSX') && file_exists($sabona_pb_dir . '/sabona-pb-lib-simplexlsx.php')) {
    require_once $sabona_pb_dir . '/sabona-pb-lib-simplexlsx.php';
}

final class Sabona_PB_Import_MVP
{
    const OPT_CAT_MAP = 'sabona_pb_import_category_map';
    const OPT_PHOTO_QUEUE = 'sabona_pb_photo_queue';
    const YA_API = 'https://cloud-api.yandex.net/v1/disk/public/resources';
    const PHOTOS_PER_PRODUCT = 8;
    const PHOTO_BATCH = 3;
    const PHOTO_MAX_PX = 1200;

    public static function init()
    {
        add_action('admin_menu', [__CLASS__, 'menu']);
        add_action('admin_post_sabona_pb_import_preview', [__CLASS__, 'handle_preview']);
        add_action('admin_post_sabona_pb_import_run', [__CLASS__, 'handle_run']);
        add_action('admin_post_sabona_legacy_import_preview', [__CLASS__, 'handle_legacy_preview']);
        add_action('admin_post_sabona_legacy_import_run', [__CLASS__, 'handle_legacy_run']);
        add_action('admin_post_sabona_legacy_import_direct', [__CLASS__, 'handle_legacy_direct']);
        add_action('wp_ajax_sabona_pb_photos_batch', [__CLASS__, 'ajax_photos_batch']);
    }

    public static function default_category_map()
    {
        return [
            'Кухня' => 418,
            'Сад' => 409,
            // Было 473 — июльский дубль «Корзин», удалён 17.12; настоящие «Корзины» — 413.
            'Уборка' => 413,
            'Хранение' => 412,
        ];
    }

    public static function category_map()
    {
        $saved = get_option(self::OPT_CAT_MAP, null);
        return (is_array($saved) && $saved) ? $saved : self::default_category_map();
    }

    /** Метка категории ПБ → ID по словарю (регистр, ё/е и пробелы не важны); 0 — нет в словаре. */
    public static function pb_term_id($label, array $map)
    {
        $n = self::norm_cat($label);
        if ($n === '') {
            return 0;
        }
        foreach ($map as $k => $tid) {
            if (self::norm_cat($k) === $n) {
                // Удалённую категорию WP молча пропустит, и WooCommerce положит товар в «Горшки для цветов».
                return isset(self::cat_index()['by_id'][(int) $tid]) ? (int) $tid : 0;
            }
        }
        return 0;
    }

    public static function menu()
    {
        add_submenu_page(
            'woocommerce',
            'Импорт ПБ',
            'Импорт ПБ',
            'manage_woocommerce',
            'sabona-pb-import',
            [__CLASS__, 'render']
        );
    }

    public static function synonyms()
    {
        // Штрихкод первым: иначе синоним «код» заберёт колонку «Штрихкод».
        return [
            'barcode' => ['штрихкод', 'штрих-код', 'barcode', 'ean'],
            'sku' => ['код', 'артикул', 'articul', 'sku', 'code'],
            'name' => ['номенклатура', 'название', 'наименование', 'name', 'title', 'товар'],
            'price' => ['цена с ндс', 'цена', 'price'],
            'category' => ['категория', 'раздел', 'группа', 'category'],
            'color' => ['цвет', 'color'],
            'size' => ['размер изделия , дхшхв', 'размер изделия', 'размер', 'габариты', 'дхшхв', 'size'],
            'pack_qty' => ['кол-во в упаковке', 'количество в упаковке', 'в упаковке', 'упаковка', 'pack'],
            'vat' => ['ставка ндс', 'ндс', 'vat'],
            'status' => ['статус', 'status'],
            'photo_url' => ['ссылка на фото', 'url фото', 'photo url', 'ссылка'],
            'photo' => ['фото', 'photo', 'image'],
            'description' => ['описание', 'description'],
        ];
    }

    public static function norm_header($h)
    {
        $h = trim(mb_strtolower((string) $h));
        return preg_replace('/\s+/u', ' ', $h);
    }

    /** Колонка под синонимы: сначала точное совпадение по их порядку, потом вхождение («цена» не заберёт «цена без ндс», если есть «цена с ндс»). */
    public static function find_header(array $norm, array $used, array $syns)
    {
        foreach ([true, false] as $exact) {
            foreach ($syns as $syn) {
                foreach ($norm as $i => $nh) {
                    if (isset($used[$i]) || $nh === '') {
                        continue;
                    }
                    if ($exact ? $nh === $syn : mb_strpos($nh, $syn) !== false) {
                        return $i;
                    }
                }
            }
        }
        return null;
    }

    /** Файл старого шаблона (GUID, Раздел 2–4) — его разбирает только блок «Б». */
    public static function looks_legacy(array $headers)
    {
        foreach ($headers as $h) {
            if (in_array(rtrim(self::norm_header($h), '*'), ['guid', 'раздел 2', 'раздел 3', 'раздел 4'], true)) {
                return true;
            }
        }
        return false;
    }

    /** «Скрыть»: те же значения, что фильтр темы my_change_status_by_acf_skryt для WP All Import. */
    public static function is_truthy($v)
    {
        return in_array(strtolower(trim((string) $v)), ['1', 'true', 'yes', 'on'], true);
    }

    /** «1 234,50» (в т.ч. с неразрывным пробелом) → 1234.5; не число → 0. */
    public static function parse_price($raw)
    {
        $v = str_replace(',', '.', preg_replace('/[\s\x{00A0}]+/u', '', (string) $raw));
        return is_numeric($v) ? round((float) $v, 2) : 0;
    }

    /** Реальный GUID 1С, а не заглушка «артикул_provider». */
    public static function is_real_guid($guid)
    {
        $guid = (string) $guid;
        return $guid !== '' && substr($guid, -9) !== '_provider';
    }

    public static function map_rows(array $headers, array $rows)
    {
        $norm = [];
        foreach ($headers as $i => $h) {
            $norm[$i] = self::norm_header($h);
        }
        $column_map = [];
        $used = [];
        foreach (self::synonyms() as $field => $syns) {
            $i = self::find_header($norm, $used, $syns);
            if ($i !== null) {
                $column_map[$field] = $i;
                $used[$i] = true;
            }
        }
        $unmapped = [];
        foreach ($norm as $i => $nh) {
            if ($nh === '' || isset($used[$i])) {
                continue;
            }
            $unmapped[] = ['index' => $i, 'header' => $headers[$i]];
        }

        $out = [];
        foreach ($rows as $row) {
            $item = self::row_to_item($row, $column_map);
            if ($item['sku'] === '' && $item['name'] === '') {
                continue;
            }
            $out[] = $item;
        }
        return compact('column_map', 'unmapped') + ['rows' => $out];
    }

    private static function cell(array $row, array $map, $field)
    {
        if (!isset($map[$field])) {
            return '';
        }
        $i = $map[$field];
        return isset($row[$i]) ? trim((string) $row[$i]) : '';
    }

    private static function clean_num_str($v)
    {
        $v = trim((string) $v);
        // «00000018760» — артикул 1С, на сайте SKU хранится с нулями; без них товар не находится и создаётся дубль (27.11).
        if (preg_match('/^\d+$/', $v)) {
            return $v;
        }
        if (preg_match('/^\d+\.0$/', $v)) {
            $v = substr($v, 0, -2);
        }
        if (is_numeric($v) && floor((float) $v) == (float) $v) {
            $v = (string) (int) round((float) $v);
        }
        return $v;
    }

    /** «21,7-21,7-27,7» → «21,7×21,7×27,7 см» (в файлах ПБ размеры в сантиметрах). */
    private static function format_size($raw)
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return '';
        }
        $parts = preg_split('/\s*[-xх×*]\s*/u', $raw);
        $nums = array_filter($parts, function ($p) {
            return preg_match('/^\d+(?:[.,]\d+)?$/', $p);
        });
        if (count($parts) < 2 || count($nums) !== count($parts)) {
            return $raw;
        }
        return implode('×', array_map(function ($p) {
            return str_replace('.', ',', $p);
        }, $parts)) . ' см';
    }

    /** Текст из колонки «Описание»: абзацы в <p>, строки с «•» — списком. */
    private static function format_description($text)
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", (string) $text));
        if ($text === '') {
            return '';
        }
        $html = '';
        $list = [];
        $flush = function () use (&$html, &$list) {
            if (!$list) {
                return;
            }
            $html .= '<ul>';
            foreach ($list as $li) {
                $html .= '<li>' . esc_html($li) . '</li>';
            }
            $html .= '</ul>';
            $list = [];
        };
        foreach (explode("\n", $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                $flush();
                continue;
            }
            if (preg_match('/^[•\-\*]\s*(.+)$/u', $line, $m)) {
                $list[] = $m[1];
                continue;
            }
            $flush();
            $html .= '<p>' . esc_html($line) . '</p>';
        }
        $flush();
        return $html;
    }

    public static function row_to_item(array $row, array $map)
    {
        $sku = self::clean_num_str(self::cell($row, $map, 'sku'));
        $price = self::parse_price(self::cell($row, $map, 'price'));
        $barcode = self::clean_num_str(self::cell($row, $map, 'barcode'));
        $pack = self::clean_num_str(self::cell($row, $map, 'pack_qty'));
        $chars = [];
        if (self::cell($row, $map, 'color') !== '') {
            $chars[] = ['Цвет', self::cell($row, $map, 'color')];
        }
        $size = self::format_size(self::cell($row, $map, 'size'));
        if ($size !== '') {
            $chars[] = ['Размер (Д×Ш×В)', $size];
        }
        if ($pack !== '') {
            $chars[] = ['Количество в упаковке', $pack];
        }
        if ($barcode !== '') {
            $chars[] = ['Штрихкод', $barcode];
        }
        $photo = self::cell($row, $map, 'photo');
        if ($photo === '' || in_array(mb_strtolower($photo), ['фото1', 'фото'], true)) {
            $photo = $sku !== '' ? $sku . '.jpg' : '';
        }
        $photo_url = self::cell($row, $map, 'photo_url');
        if (!preg_match('#^https?://#i', $photo_url)) {
            $photo_url = '';
            foreach ($row as $v) {
                $v = trim((string) $v);
                if (preg_match('#^https?://#i', $v) && self::is_yandex_disk($v)) {
                    $photo_url = $v;
                    break;
                }
            }
        }
        $name = self::cell($row, $map, 'name');
        if ($name !== '' && $sku !== '' && !preg_match('/(^|\s)' . preg_quote($sku, '/') . '$/u', $name)) {
            $name .= ' ' . $sku;
        }
        return [
            'sku' => $barcode !== '' ? $barcode : $sku,
            'code' => $sku,
            'name' => $name,
            'price' => $price,
            'category' => self::cell($row, $map, 'category'),
            'photo' => $photo,
            'photo_url' => $photo_url,
            'description' => self::cell($row, $map, 'description'),
            'guid' => $sku !== '' ? $sku . '_provider' : '',
            'barcode_meta' => $barcode,
            'characteristics' => $chars,
        ];
    }

    public static function parse_csv($path)
    {
        $raw = file_get_contents($path);
        if ($raw === false || $raw === '') {
            throw new Exception('Пустой файл.');
        }
        $fh = fopen($path, 'rb');
        $bom = fread($fh, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($fh);
        }
        $first = fgets($fh);
        rewind($fh);
        if ($bom === "\xEF\xBB\xBF") {
            fread($fh, 3);
        }
        $semi = substr_count((string) $first, ';');
        $comma = substr_count((string) $first, ',');
        $delim = ($comma > $semi) ? ',' : ';';
        $headers = fgetcsv($fh, 0, $delim);
        if (!$headers) {
            fclose($fh);
            throw new Exception('Нет заголовков.');
        }
        $headers = array_map('trim', $headers);
        $rows = [];
        while (($data = fgetcsv($fh, 0, $delim)) !== false) {
            $empty = true;
            foreach ($data as $v) {
                if (trim((string) $v) !== '') {
                    $empty = false;
                    break;
                }
            }
            if ($empty) {
                continue;
            }
            while (count($data) < count($headers)) {
                $data[] = '';
            }
            $rows[] = $data;
        }
        fclose($fh);
        if (!$rows) {
            throw new Exception('Нет данных.');
        }
        return ['headers' => $headers, 'rows' => $rows];
    }

    public static function sheet_to_table(array $matrix)
    {
        if (!$matrix) {
            throw new Exception('Пустой лист Excel.');
        }
        $headers = array_map(function ($h) {
            return trim((string) $h);
        }, $matrix[0]);
        // drop trailing empty header cells
        while ($headers && end($headers) === '') {
            array_pop($headers);
        }
        if (!$headers) {
            throw new Exception('Нет строки заголовков в Excel.');
        }
        $col_n = count($headers);
        $rows = [];
        for ($i = 1, $n = count($matrix); $i < $n; $i++) {
            $data = $matrix[$i];
            while (count($data) < $col_n) {
                $data[] = '';
            }
            $data = array_slice($data, 0, $col_n);
            $empty = true;
            foreach ($data as $v) {
                if (trim((string) $v) !== '') {
                    $empty = false;
                    break;
                }
            }
            if ($empty) {
                continue;
            }
            $rows[] = array_map(function ($v) {
                if (is_float($v) || is_int($v)) {
                    return (string) $v;
                }
                return trim((string) $v);
            }, $data);
        }
        if (!$rows) {
            throw new Exception('Нет строк данных в Excel.');
        }
        return ['headers' => $headers, 'rows' => $rows];
    }

    public static function parse_xls($path)
    {
        if (!class_exists('\\Shuchkin\\SimpleXLS')) {
            throw new Exception('Библиотека SimpleXLS не установлена (sabona-pb-lib-simplexls.php).');
        }
        $xls = \Shuchkin\SimpleXLS::parse($path);
        if (!$xls) {
            throw new Exception('Не удалось прочитать .xls: ' . \Shuchkin\SimpleXLS::parseError());
        }
        $matrix = $xls->rows(0);
        $links = self::xls_hyperlinks((string) $xls->data);
        return self::sheet_to_table(self::apply_links($matrix, $links));
    }

    /**
     * Ячейки с гиперссылкой («Фото1» → URL). Читаем записи HLINK (0x01B8) первого листа из потока Workbook.
     */
    public static function xls_hyperlinks($data)
    {
        $links = [];
        $len = strlen($data);
        $pos = 0;
        $stack = [];
        $sheet = -1;
        while ($pos + 4 <= $len) {
            $code = ord($data[$pos]) | (ord($data[$pos + 1]) << 8);
            $size = ord($data[$pos + 2]) | (ord($data[$pos + 3]) << 8);
            $body = $pos + 4;
            if ($body + $size > $len) {
                break;
            }
            if ($code === 0x0809 && $size >= 4) {
                $type = ord($data[$body + 2]) | (ord($data[$body + 3]) << 8);
                if ($type === 0x10) {
                    $sheet++;
                }
                $stack[] = $type;
            } elseif ($code === 0x000A) {
                array_pop($stack);
            } elseif ($code === 0x01B8 && $size > 8 && end($stack) === 0x10 && $sheet === 0) {
                $rec = substr($data, $body, $size);
                $row = ord($rec[0]) | (ord($rec[1]) << 8);
                $col = ord($rec[4]) | (ord($rec[5]) << 8);
                $url = self::utf16_url($rec);
                if ($url !== '') {
                    $links[$row][$col] = $url;
                }
            }
            $pos = $body + $size;
        }
        return $links;
    }

    private static function utf16_url($bin)
    {
        foreach (["h\0t\0t\0p\0", "H\0T\0T\0P\0"] as $needle) {
            $start = strpos($bin, $needle);
            if ($start === false) {
                continue;
            }
            $out = '';
            for ($i = $start, $n = strlen($bin) - 1; $i < $n; $i += 2) {
                $pair = substr($bin, $i, 2);
                if ($pair === "\0\0") {
                    break;
                }
                $out .= $pair;
            }
            $url = trim((string) mb_convert_encoding($out, 'UTF-8', 'UTF-16LE'));
            return preg_match('#^https?://\S+$#i', $url) ? $url : '';
        }
        return '';
    }

    private static function apply_links(array $matrix, array $links)
    {
        foreach ($links as $r => $cols) {
            if (!isset($matrix[$r])) {
                continue;
            }
            foreach ($cols as $c => $url) {
                while (count($matrix[$r]) <= $c) {
                    $matrix[$r][] = '';
                }
                $matrix[$r][$c] = $url;
            }
        }
        return $matrix;
    }

    /**
     * Гиперссылки первого листа .xlsx: <hyperlink ref="G2" r:id="rIdN"> + sheet rels.
     */
    public static function xlsx_hyperlinks($path)
    {
        if (!class_exists('ZipArchive')) {
            return [];
        }
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return [];
        }
        $sheet_path = 'xl/worksheets/sheet1.xml';
        $wb = (string) $zip->getFromName('xl/workbook.xml');
        $wb_rels = (string) $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($wb !== '' && preg_match('#<sheet\b[^>]*\br:id="([^"]+)"#', $wb, $m)
            && preg_match('#<Relationship\b[^>]*\bId="' . preg_quote($m[1], '#') . '"[^>]*\bTarget="([^"]+)"#', $wb_rels, $t)) {
            $target = ltrim($t[1], '/');
            $sheet_path = (strpos($target, 'xl/') === 0) ? $target : 'xl/' . $target;
        }
        $sheet = (string) $zip->getFromName($sheet_path);
        $rels_path = dirname($sheet_path) . '/_rels/' . basename($sheet_path) . '.rels';
        $rels = (string) $zip->getFromName($rels_path);
        $zip->close();
        if ($sheet === '' || $rels === '') {
            return [];
        }
        $targets = [];
        if (preg_match_all('#<Relationship\b[^>]*>#', $rels, $all)) {
            foreach ($all[0] as $tag) {
                if (preg_match('#\bId="([^"]+)"#', $tag, $id) && preg_match('#\bTarget="([^"]+)"#', $tag, $tg)) {
                    $targets[$id[1]] = html_entity_decode($tg[1], ENT_QUOTES | ENT_XML1, 'UTF-8');
                }
            }
        }
        $links = [];
        if (preg_match_all('#<hyperlink\b[^>]*>#', $sheet, $hl)) {
            foreach ($hl[0] as $tag) {
                if (!preg_match('#\bref="([A-Z]+)(\d+)#', $tag, $ref) || !preg_match('#\br:id="([^"]+)"#', $tag, $rid)) {
                    continue;
                }
                $url = isset($targets[$rid[1]]) ? $targets[$rid[1]] : '';
                if (!preg_match('#^https?://#i', $url)) {
                    continue;
                }
                $col = 0;
                foreach (str_split($ref[1]) as $ch) {
                    $col = $col * 26 + (ord($ch) - 64);
                }
                $links[(int) $ref[2] - 1][$col - 1] = $url;
            }
        }
        return $links;
    }

    public static function parse_xlsx($path)
    {
        if (!class_exists('\\Shuchkin\\SimpleXLSX')) {
            throw new Exception('Библиотека SimpleXLSX не установлена (sabona-pb-lib-simplexlsx.php).');
        }
        $xlsx = \Shuchkin\SimpleXLSX::parse($path);
        if (!$xlsx) {
            throw new Exception('Не удалось прочитать .xlsx: ' . \Shuchkin\SimpleXLSX::parseError());
        }
        return self::sheet_to_table(self::apply_links($xlsx->rows(0), self::xlsx_hyperlinks($path)));
    }

    public static function parse_upload(array $file)
    {
        $name = isset($file['name']) ? $file['name'] : '';
        $tmp = isset($file['tmp_name']) ? $file['tmp_name'] : '';
        if (!$tmp || !is_uploaded_file($tmp)) {
            throw new Exception('Файл не загружен.');
        }
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($ext === 'csv' || $ext === 'txt') {
            return self::parse_csv($tmp);
        }
        if ($ext === 'xls') {
            return self::parse_xls($tmp);
        }
        if ($ext === 'xlsx') {
            return self::parse_xlsx($tmp);
        }
        throw new Exception('Формат .' . $ext . ' не поддерживается. Загрузите .xls, .xlsx или .csv');
    }

    public static function handle_preview()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die('Недостаточно прав.');
        }
        check_admin_referer('sabona_pb_import_preview');
        if (empty($_FILES['pb_file']['tmp_name'])) {
            wp_safe_redirect(add_query_arg(['page' => 'sabona-pb-import', 'error' => 'nofile'], admin_url('admin.php')));
            exit;
        }
        $file = $_FILES['pb_file'];
        try {
            $parsed = self::parse_upload($file);
            if (self::looks_legacy($parsed['headers'])) {
                throw new Exception('Это файл старого шаблона (есть колонки GUID / Раздел 2–4). Блок «А» его не разберёт: категории не найдутся, GUID и характеристики потеряются. Загрузите файл ниже, в блоке «Б. Старый шаблон».');
            }
            $mapped = self::map_rows($parsed['headers'], $parsed['rows']);
        } catch (Exception $e) {
            wp_safe_redirect(add_query_arg(['page' => 'sabona-pb-import', 'error' => rawurlencode($e->getMessage())], admin_url('admin.php')));
            exit;
        }
        $cat_missing = [];
        $map = self::category_map();
        foreach ($mapped['rows'] as $row) {
            if (!self::pb_term_id($row['category'], $map)) {
                $label = $row['category'] !== '' ? $row['category'] : '(пусто)';
                $cat_missing[$label] = ($cat_missing[$label] ?? 0) + 1;
            }
        }
        set_transient('sabona_pb_import_preview_' . get_current_user_id(), [
            'headers' => $parsed['headers'],
            'column_map' => $mapped['column_map'],
            'unmapped' => $mapped['unmapped'],
            'rows' => array_slice($mapped['rows'], 0, 25),
            'total' => count($mapped['rows']),
            'all_rows' => $mapped['rows'],
            'source_name' => sanitize_file_name($file['name']),
            'cat_missing' => $cat_missing,
        ], 30 * MINUTE_IN_SECONDS);
        delete_transient('sabona_pb_import_result_' . get_current_user_id());
        wp_safe_redirect(add_query_arg(['page' => 'sabona-pb-import', 'step' => 'preview'], admin_url('admin.php')));
        exit;
    }

    public static function handle_run()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die('Недостаточно прав.');
        }
        check_admin_referer('sabona_pb_import_run');
        $preview = get_transient('sabona_pb_import_preview_' . get_current_user_id());
        if (!$preview || empty($preview['all_rows'])) {
            wp_safe_redirect(add_query_arg(['page' => 'sabona-pb-import', 'error' => 'nopreview'], admin_url('admin.php')));
            exit;
        }
        $status = isset($_POST['product_status']) ? sanitize_key($_POST['product_status']) : 'draft';
        if (!in_array($status, ['draft', 'publish'], true)) {
            $status = 'draft';
        }
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }
        $result = self::import($preview['all_rows'], $status);
        set_transient('sabona_pb_import_result_' . get_current_user_id(), $result, HOUR_IN_SECONDS);
        // Повторное нажатие не запускает тот же файл ещё раз.
        delete_transient('sabona_pb_import_preview_' . get_current_user_id());
        wp_safe_redirect(add_query_arg(['page' => 'sabona-pb-import', 'step' => 'done'], admin_url('admin.php')));
        exit;
    }

    /** Синонимы только для старого шаблона Стаса (макросы → XML). */
    public static function legacy_synonyms()
    {
        return [
            'sku' => ['артикул'],
            'name' => ['номенклатура'],
            'price' => ['цена'],
            'photo' => ['фото'],
            'guid' => ['guid'],
            'description' => ['описание'],
            'stock_status' => ['статус наличия'],
            'stock_flag' => ['наличие'],
            'hide' => ['скрыть'],
            'chars_html' => ['характеристики'],
            'section1' => ['раздел 1'],
            'section2' => ['раздел 2'],
            'section3' => ['раздел 3'],
            'section4' => ['раздел 4'],
        ];
    }

    public static function map_legacy_rows(array $headers, array $rows)
    {
        $norm = [];
        foreach ($headers as $i => $h) {
            $norm[$i] = rtrim(self::norm_header($h), '*');
        }
        $column_map = [];
        $used = [];
        foreach (self::legacy_synonyms() as $field => $syns) {
            foreach ($norm as $i => $nh) {
                if (isset($used[$i]) || $nh === '') {
                    continue;
                }
                foreach ($syns as $syn) {
                    if ($nh === $syn) {
                        $column_map[$field] = $i;
                        $used[$i] = true;
                        break 2;
                    }
                }
            }
        }
        if (!isset($column_map['name']) || (!isset($column_map['sku']) && !isset($column_map['guid']))) {
            throw new Exception('Это не старый шаблон: нужны колонки «Номенклатура» и «Артикул» или «GUID».');
        }
        $unmapped = [];
        foreach ($norm as $i => $nh) {
            if ($nh === '' || isset($used[$i]) || $nh === '№' || $nh === 'no') {
                continue;
            }
            $unmapped[] = ['index' => $i, 'header' => $headers[$i]];
        }
        $out = [];
        foreach ($rows as $row) {
            $item = self::legacy_row_to_item($row, $column_map);
            if ($item['sku'] === '' && $item['name'] === '') {
                continue;
            }
            $out[] = $item;
        }
        return compact('column_map', 'unmapped') + ['rows' => $out];
    }

    public static function legacy_row_to_item(array $row, array $map)
    {
        $sku = self::clean_num_str(self::cell($row, $map, 'sku'));
        $price = self::parse_price(self::cell($row, $map, 'price'));
        $guid = self::cell($row, $map, 'guid');
        $photo = self::cell($row, $map, 'photo');
        $photo_url = '';
        $photo_files = '';
        if (preg_match('#^https?://#i', $photo)) {
            $photo_url = $photo;
        } elseif ($photo !== '') {
            $files = array_filter(array_map('trim', explode(',', $photo)));
            $photo_files = implode(',', $files);
            if ($photo_files === '' && $sku !== '') {
                $photo_files = $sku . '.jpg';
            }
        }
        $sections = array_filter([
            self::cell($row, $map, 'section2'),
            self::cell($row, $map, 'section3'),
            self::cell($row, $map, 'section4'),
        ], function ($v) {
            return $v !== '' && mb_strtolower($v) !== 'каталог';
        });
        $stock_status = mb_strtolower(self::cell($row, $map, 'stock_status'));
        $stock_flag = self::cell($row, $map, 'stock_flag');
        // «Статус наличия» главнее колонки «Наличие».
        // instock → витрина «В наличии» (поле в_наличии пустое).
        // available to order / onbackorder / «под заказ» → витрина «Под заказ».
        // «Наличие» = 1 значит под заказ только если статуса нет.
        // Цена или другой текст в «Наличие» (сдвиг колонок) флагом не считается.
        $explicit_instock = in_array($stock_status, ['instock', 'in stock', 'в наличии'], true);
        $explicit_order = in_array($stock_status, ['available to order', 'onbackorder', 'под заказ', 'предзаказ'], true);
        if ($explicit_instock) {
            $on_order = false;
        } elseif ($explicit_order) {
            $on_order = true;
        } else {
            $on_order = ($stock_flag === '1');
        }
        return [
            'sku' => $sku,
            'code' => '',
            'name' => self::cell($row, $map, 'name'),
            'price' => $price,
            'category' => $sections ? end($sections) : '',
            'category_path' => array_values($sections),
            'photo' => $photo_files !== '' ? $photo_files : $photo,
            'photo_url' => $photo_url,
            'photo_files' => $photo_files,
            'description' => self::cell($row, $map, 'description'),
            'chars_html' => self::cell($row, $map, 'chars_html'),
            'guid' => $guid !== '' ? $guid : ($sku !== '' ? $sku . '_provider' : ''),
            'barcode_meta' => $sku,
            'characteristics' => self::parse_chars_html(self::cell($row, $map, 'chars_html')),
            'on_order' => $on_order,
            'hide' => self::cell($row, $map, 'hide'),
            'hide_col' => isset($map['hide']),
            'format' => 'legacy',
        ];
    }

    /** Разбор уже готового HTML характеристик из старого шаблона. */
    public static function parse_chars_html($html)
    {
        $html = trim((string) $html);
        if ($html === '') {
            return [];
        }
        $chars = [];
        if (preg_match_all('/<p>\s*<strong>([^<:]+)[:\s]*<\/strong>\s*([^<]*)<\/p>/iu', $html, $m, PREG_SET_ORDER)) {
            foreach ($m as $row) {
                $name = trim($row[1]);
                $val = trim($row[2]);
                if ($name !== '' && $val !== '') {
                    $chars[] = [$name, $val];
                }
            }
        }
        return $chars;
    }

    /** Нормализация имени категории для сравнения (ё→е, регистр, пробелы). */
    public static function norm_cat($s)
    {
        $s = mb_strtolower(trim(str_replace('ё', 'е', (string) $s)));
        return preg_replace('/\s+/u', ' ', $s);
    }

    /** Индекс product_cat: by_id + by_norm → [term objects]. */
    private static function cat_index()
    {
        static $idx = null;
        if ($idx !== null) {
            return $idx;
        }
        $idx = ['by_id' => [], 'by_norm' => []];
        $terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false, 'number' => 0]);
        if (is_wp_error($terms) || !$terms) {
            return $idx;
        }
        foreach ($terms as $t) {
            $idx['by_id'][(int) $t->term_id] = $t;
            $idx['by_norm'][self::norm_cat($t->name)][] = $t;
        }
        return $idx;
    }

    private static function cat_is_under($term_id, $ancestor_id, array $idx)
    {
        $term_id = (int) $term_id;
        $ancestor_id = (int) $ancestor_id;
        if (!$term_id || !$ancestor_id) {
            return false;
        }
        if ($term_id === $ancestor_id) {
            return true;
        }
        $guard = 0;
        while ($term_id && isset($idx['by_id'][$term_id]) && $guard++ < 20) {
            $parent = (int) $idx['by_id'][$term_id]->parent;
            if ($parent === $ancestor_id) {
                return true;
            }
            $term_id = $parent;
        }
        return false;
    }

    private static function cat_root_norm($term_id, array $idx)
    {
        $term_id = (int) $term_id;
        $guard = 0;
        while ($term_id && isset($idx['by_id'][$term_id]) && $guard++ < 20) {
            $t = $idx['by_id'][$term_id];
            if (!(int) $t->parent) {
                return self::norm_cat($t->name);
            }
            $term_id = (int) $t->parent;
        }
        return '';
    }

    /**
     * Кандидаты имени сегмента Excel → имена на сайте.
     * Учитывает ветку пластика и «Товары для дома» → текстиль.
     */
    public static function cat_segment_aliases($segment, $parent_id, array $idx)
    {
        $n = self::norm_cat($segment);
        $out = [$n];
        $global = [
            'товары для дома' => 'текстиль и расходники для гостиниц оптом',
            'коробки и ящики' => 'коробки, ящики и контейнеры для хранения',
            'коробки и ящики хранение' => 'коробки, ящики и контейнеры для хранения',
            'мешки для мусора' => 'мешки и пакеты для мусора',
        ];
        if (isset($global[$n])) {
            $out[] = $global[$n];
        }
        $root = self::cat_root_norm($parent_id, $idx);
        $plastic_root = self::cat_id_by_norm('изделия из твердого пластика', $idx);
        $under_plastic = ($root === 'изделия из твердого пластика')
            || ($parent_id && $plastic_root && self::cat_is_under($parent_id, $plastic_root, $idx));
        if ($under_plastic) {
            $plastic = [
                'для кухни' => 'пластиковые изделия для кухни',
                'хранение' => 'пластиковые изделия для хранения',
                'для ванной' => 'пластиковые изделия для ванной',
                'для детей' => 'пластиковые изделия для детей',
                'для животных' => 'пластиковые изделия для животных',
            ];
            if (isset($plastic[$n])) {
                $out[] = $plastic[$n];
            }
        }
        if ($root === 'одноразовая посуда' && $n === 'наборы') {
            $out[] = 'наборы одноразовой посуды';
        }
        return array_values(array_unique($out));
    }

    private static function cat_id_by_norm($norm, array $idx)
    {
        $list = $idx['by_norm'][$norm] ?? [];
        return $list ? (int) $list[0]->term_id : 0;
    }

    private static function cat_pick(array $norm_names, $parent_id, array $idx, $prefer_root = 0)
    {
        $parent_id = (int) $parent_id;
        // 1) прямой ребёнок текущего родителя
        foreach ($norm_names as $nn) {
            foreach ($idx['by_norm'][$nn] ?? [] as $t) {
                if ((int) $t->parent === $parent_id) {
                    return (int) $t->term_id;
                }
            }
        }
        // 2) потомок уже найденной ветки / предпочитаемого корня
        $anchor = $parent_id ?: (int) $prefer_root;
        if ($anchor) {
            foreach ($norm_names as $nn) {
                foreach ($idx['by_norm'][$nn] ?? [] as $t) {
                    if (self::cat_is_under((int) $t->term_id, $anchor, $idx)) {
                        return (int) $t->term_id;
                    }
                }
            }
        }
        // Ветка уже найдена, а имени в ней нет — не прыгаем в другую ветку
        // (так товары уезжали в корневые дубли «Мешки для мусора», «Пакеты для льда» и т.п.).
        if ($parent_id) {
            return 0;
        }
        // 3) начало пути: единственный термин с таким именем
        $all = [];
        foreach ($norm_names as $nn) {
            foreach ($idx['by_norm'][$nn] ?? [] as $t) {
                $all[$t->term_id] = $t;
            }
        }
        if (count($all) === 1) {
            return (int) reset($all)->term_id;
        }
        // 4) несколько — только корневой; иначе не угадываем
        foreach ($all as $t) {
            if (!(int) $t->parent) {
                return (int) $t->term_id;
            }
        }
        return 0;
    }

    /**
     * Путь Раздел2→3→4 из старого шаблона → ID категории сайта.
     * Алиасы: «Товары для дома»→текстиль; под пластиком «Хранение/Для кухни…»→«Пластиковые изделия…».
     */
    public static function resolve_category_path(array $path)
    {
        return self::resolve_category_info($path)['id'];
    }

    /** То же + какие разделы пути на сайте не нашлись (для превью и отчёта). */
    public static function resolve_category_info(array $path)
    {
        $out = ['id' => 0, 'missing' => []];
        if (!$path) {
            return $out;
        }
        $idx = self::cat_index();
        if (!$idx['by_id']) {
            return $out;
        }
        $parent = 0;
        $root = 0;
        foreach ($path as $name) {
            $name = trim((string) $name);
            if ($name === '' || self::norm_cat($name) === 'каталог') {
                continue;
            }
            $aliases = self::cat_segment_aliases($name, $parent, $idx);
            $id = self::cat_pick($aliases, $parent, $idx, $root);
            if (!$id) {
                $out['missing'][] = $name;
                continue;
            }
            $out['id'] = $id;
            $parent = $id;
            if (!$root) {
                $root = $id;
            }
        }
        return $out;
    }

    /** «Раздел → категория» для превью: по одному разу на путь. */
    public static function category_report(array $rows)
    {
        $report = [];
        foreach ($rows as $row) {
            $path = (array) ($row['category_path'] ?? []);
            $key = implode(' → ', $path);
            if (!isset($report[$key])) {
                $report[$key] = self::resolve_category_info($path) + ['rows' => 0];
            }
            $report[$key]['rows']++;
        }
        return $report;
    }

    public static function handle_legacy_preview()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die('Недостаточно прав.');
        }
        check_admin_referer('sabona_legacy_import_preview');
        if (empty($_FILES['legacy_file']['tmp_name'])) {
            wp_safe_redirect(add_query_arg(['page' => 'sabona-pb-import', 'error' => 'nofile', 'mode' => 'legacy'], admin_url('admin.php')));
            exit;
        }
        $file = $_FILES['legacy_file'];
        try {
            $parsed = self::parse_upload($file);
            $mapped = self::map_legacy_rows($parsed['headers'], $parsed['rows']);
        } catch (Exception $e) {
            wp_safe_redirect(add_query_arg(['page' => 'sabona-pb-import', 'error' => rawurlencode($e->getMessage()), 'mode' => 'legacy'], admin_url('admin.php')));
            exit;
        }
        set_transient('sabona_legacy_import_preview_' . get_current_user_id(), [
            'headers' => $parsed['headers'],
            'column_map' => $mapped['column_map'],
            'unmapped' => $mapped['unmapped'],
            'rows' => array_slice($mapped['rows'], 0, 25),
            'total' => count($mapped['rows']),
            'all_rows' => $mapped['rows'],
            'source_name' => sanitize_file_name($file['name']),
            'format' => 'legacy',
            'cat_report' => self::category_report($mapped['rows']),
        ], 30 * MINUTE_IN_SECONDS);
        delete_transient('sabona_legacy_import_result_' . get_current_user_id());
        wp_safe_redirect(add_query_arg(['page' => 'sabona-pb-import', 'step' => 'legacy_preview'], admin_url('admin.php')));
        exit;
    }

    public static function handle_legacy_run()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die('Недостаточно прав.');
        }
        check_admin_referer('sabona_legacy_import_run');
        $preview = get_transient('sabona_legacy_import_preview_' . get_current_user_id());
        if (!$preview || empty($preview['all_rows'])) {
            wp_safe_redirect(add_query_arg(['page' => 'sabona-pb-import', 'error' => 'nopreview', 'mode' => 'legacy'], admin_url('admin.php')));
            exit;
        }
        $status = isset($_POST['product_status']) ? sanitize_key($_POST['product_status']) : 'draft';
        if (!in_array($status, ['draft', 'publish'], true)) {
            $status = 'draft';
        }
        $update_existing = !empty($_POST['update_existing']);
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }
        $result = self::import_legacy($preview['all_rows'], $status, $update_existing);
        $result['source_name'] = $preview['source_name'] ?? '';
        $result['update_existing'] = $update_existing;
        set_transient('sabona_legacy_import_result_' . get_current_user_id(), $result, HOUR_IN_SECONDS);
        delete_transient('sabona_legacy_import_preview_' . get_current_user_id());
        wp_safe_redirect(add_query_arg(['page' => 'sabona-pb-import', 'step' => 'legacy_done'], admin_url('admin.php')));
        exit;
    }

    /** Файл как есть → сразу импорт, без превью. */
    public static function handle_legacy_direct()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die('Недостаточно прав.');
        }
        check_admin_referer('sabona_legacy_import_direct');
        if (empty($_FILES['legacy_file']['tmp_name'])) {
            wp_safe_redirect(add_query_arg(['page' => 'sabona-pb-import', 'error' => 'nofile', 'mode' => 'legacy'], admin_url('admin.php')));
            exit;
        }
        $status = isset($_POST['product_status']) ? sanitize_key($_POST['product_status']) : 'draft';
        if (!in_array($status, ['draft', 'publish'], true)) {
            $status = 'draft';
        }
        $update_existing = !empty($_POST['update_existing']);
        $file = $_FILES['legacy_file'];
        try {
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }
            $parsed = self::parse_upload($file);
            $mapped = self::map_legacy_rows($parsed['headers'], $parsed['rows']);
            $result = self::import_legacy($mapped['rows'], $status, $update_existing);
            $result['source_name'] = sanitize_file_name($file['name']);
            $result['total_rows'] = count($mapped['rows']);
            $result['update_existing'] = $update_existing;
            $result['mode'] = 'direct';
        } catch (Exception $e) {
            wp_safe_redirect(add_query_arg(['page' => 'sabona-pb-import', 'error' => rawurlencode($e->getMessage()), 'mode' => 'legacy'], admin_url('admin.php')));
            exit;
        }
        set_transient('sabona_legacy_import_result_' . get_current_user_id(), $result, HOUR_IN_SECONDS);
        delete_transient('sabona_legacy_import_preview_' . get_current_user_id());
        wp_safe_redirect(add_query_arg(['page' => 'sabona-pb-import', 'step' => 'legacy_done'], admin_url('admin.php')));
        exit;
    }

    public static function import_legacy(array $rows, $status = 'draft', $update_existing = false)
    {
        if (!class_exists('WC_Product_Simple')) {
            return ['ok' => false, 'error' => 'WooCommerce не активен.', 'created' => [], 'updated' => [], 'skipped' => [], 'counts' => ['created' => 0, 'updated' => 0, 'skipped' => 0]];
        }
        $created = [];
        $updated = [];
        $skipped = [];
        $warnings = [];
        $photo_queue = [];
        foreach ($rows as $item) {
            $sku = (string) ($item['sku'] ?? '');
            $name = (string) ($item['name'] ?? '');
            $guid = (string) ($item['guid'] ?? '');
            $label = $sku !== '' ? $sku : $guid;
            // Без артикула можно, если есть GUID: такие товары WP All Import тоже грузил.
            if ($name === '' || ($sku === '' && $guid === '')) {
                $skipped[] = ['reason' => 'нет названия или артикула/GUID', 'sku' => $label, 'detail' => $name];
                continue;
            }
            $existing_id = self::find_existing($sku, $guid, (string) ($item['code'] ?? ''));
            if ($existing_id && self::guid_conflict($existing_id, $guid)) {
                $skipped[] = ['reason' => 'артикул совпал с другим товаром (GUID разный) — строку не трогали', 'sku' => $label, 'detail' => 'ID ' . $existing_id . ' ≠ ' . $name];
                continue;
            }
            $ours = $existing_id && (
                get_post_meta($existing_id, '_sabona_pb_import', true) === '1'
                || get_post_meta($existing_id, '_sabona_legacy_import', true) === '1'
            );
            if ($existing_id && !$ours && !$update_existing) {
                $skipped[] = ['reason' => 'уже есть на сайте, не трогаем (галочка «Обновлять» снята)', 'sku' => $label, 'detail' => 'ID ' . $existing_id];
                continue;
            }
            $is_new = !$existing_id;
            $path = (array) ($item['category_path'] ?? []);
            $path_txt = $path ? implode(' → ', $path) : '(разделы пустые)';
            $cat = self::resolve_category_info($path);
            // Без категории WooCommerce положит товар в категорию по умолчанию («Горшки для цветов») — новый не создаём.
            if (!$cat['id'] && $is_new) {
                $skipped[] = ['reason' => 'раздел не найден на сайте — товар не создан', 'sku' => $label, 'detail' => $path_txt];
                continue;
            }
            $product = $existing_id ? wc_get_product($existing_id) : new WC_Product_Simple();
            if (!$product) {
                $skipped[] = ['reason' => 'no product object', 'sku' => $label];
                continue;
            }
            $product->set_name($name);
            // «Скрыть» = черновик, как фильтр темы для WP All Import. Иначе: новые — выбранный статус,
            // уже опубликованные при обновлении не уводим в черновик.
            $hide = self::is_truthy($item['hide'] ?? '');
            if ($is_new) {
                $product->set_status($hide ? 'draft' : $status);
            } elseif ($hide) {
                $product->set_status('draft');
            } elseif ($status === 'publish') {
                $product->set_status('publish');
            }
            $product->set_catalog_visibility('visible');
            if ($sku !== '') {
                try {
                    $product->set_sku($sku);
                } catch (Exception $e) {
                    $other = (int) wc_get_product_id_by_sku($sku);
                    $skipped[] = ['reason' => 'артикул уже занят другим товаром — строку не трогали', 'sku' => $label, 'detail' => $other ? 'ID ' . $other : $e->getMessage()];
                    continue;
                }
            }
            if (!empty($item['price'])) {
                $product->set_regular_price((string) $item['price']);
            }
            $product->set_manage_stock(false);
            if (!empty($item['on_order'])) {
                $product->set_stock_status('onbackorder');
                $product->set_backorders('yes');
            } else {
                $product->set_stock_status('instock');
                $product->set_backorders('no');
            }

            $chars_html = trim((string) ($item['chars_html'] ?? ''));
            if ($chars_html !== '') {
                $product->set_description($chars_html);
            } elseif (!empty($item['characteristics'])) {
                $parts = [];
                foreach ($item['characteristics'] as $pair) {
                    $parts[] = '<p><strong>' . esc_html($pair[0]) . ':</strong> ' . esc_html($pair[1]) . '</p>';
                }
                $product->set_description(implode('', $parts));
            }

            if ($cat['id']) {
                $product->set_category_ids([$cat['id']]);
            }
            if ($cat['missing']) {
                $warnings[] = [
                    'reason' => $cat['id'] ? 'раздел не найден — товар в ближайшей найденной категории' : 'раздел не найден — категории товара не меняли',
                    'sku' => $label,
                    'detail' => $path_txt,
                ];
            }

            $id = $product->save();
            if (!$id) {
                $skipped[] = ['reason' => 'save failed', 'sku' => $label];
                continue;
            }
            update_post_meta($id, '_sabona_legacy_import', '1');
            update_post_meta($id, '_sabona_pb_guid', $guid);
            update_post_meta($id, '_sabona_pb_photo_hint', $item['photo'] ?? '');
            // Поле guid, как у WP All Import: следующий импорт любым способом узнает товар.
            if (self::is_real_guid($guid) && (string) get_post_meta($id, 'guid', true) === '') {
                self::set_acf($id, 'guid', $guid);
            }
            if (!empty($item['barcode_meta'])) {
                update_post_meta($id, '_global_unique_id', $item['barcode_meta']);
            }
            if ($sku !== '') {
                self::set_acf($id, 'артикул', $sku);
            }
            if (!empty($item['on_order'])) {
                self::set_acf($id, 'в_наличии', (string) ($item['price'] ?: '1'));
            } else {
                self::set_acf($id, 'в_наличии', '');
            }
            // Колонка есть — пишем и пустое значение, чтобы снятое «Скрыть» не висело в поле.
            if (!empty($item['hide_col']) || (string) ($item['hide'] ?? '') !== '') {
                self::set_acf($id, 'skryt', (string) ($item['hide'] ?? ''));
            }
            $desc_raw = (string) ($item['description'] ?? '');
            if ($desc_raw !== '') {
                $desc = (strpos($desc_raw, '<') !== false) ? wp_kses_post($desc_raw) : self::format_description($desc_raw);
                self::set_acf($id, 'описание', $desc);
            }
            $photo_files = (string) ($item['photo_files'] ?? '');
            if ($photo_files !== '') {
                self::set_acf($id, 'ссылка_на_изображения', $photo_files);
                $no_files = self::missing_photo_files($photo_files);
                if ($no_files) {
                    $warnings[] = ['reason' => 'нет файла фото в uploads/wpallimport/files — на сайте будет пустая картинка', 'sku' => $label, 'detail' => implode(', ', $no_files)];
                }
            }
            $photo_url = (string) ($item['photo_url'] ?? '');
            if ($photo_url !== '') {
                update_post_meta($id, '_sabona_pb_photo_url', $photo_url);
                $done = (string) get_post_meta($id, '_sabona_pb_photo_done', true);
                if ($done !== $photo_url || (string) get_post_meta($id, 'ссылка_на_изображения', true) === '') {
                    $photo_queue[] = (int) $id;
                }
            }
            $entry = ['id' => $id, 'sku' => $label, 'name' => $name, 'edit' => get_edit_post_link($id, '')];
            if ($is_new) {
                $created[] = $entry;
            } else {
                $updated[] = $entry;
            }
        }
        if ($photo_queue) {
            $queue = array_map('intval', (array) get_option(self::OPT_PHOTO_QUEUE, []));
            update_option(self::OPT_PHOTO_QUEUE, array_values(array_unique(array_merge($queue, $photo_queue))), false);
        }
        return [
            'ok' => true,
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'warnings' => $warnings,
            'counts' => [
                'created' => count($created),
                'updated' => count($updated),
                'skipped' => count($skipped),
                'warnings' => count($warnings),
                'photos_queued' => count($photo_queue),
            ],
        ];
    }

    /** Имена из «Фото», которых нет в uploads/wpallimport/files (оттуда фото берёт тема). */
    private static function missing_photo_files($csv)
    {
        $upload = wp_upload_dir();
        $dir = trailingslashit($upload['basedir']) . 'wpallimport/files/';
        $out = [];
        foreach (array_filter(array_map('trim', explode(',', (string) $csv))) as $f) {
            if (!file_exists($dir . basename($f))) {
                $out[] = $f;
            }
        }
        return $out;
    }

    public static function import(array $rows, $status = 'draft')
    {
        if (!class_exists('WC_Product_Simple')) {
            return ['ok' => false, 'error' => 'WooCommerce не активен.', 'created' => [], 'updated' => [], 'skipped' => [], 'counts' => ['created' => 0, 'updated' => 0, 'skipped' => 0]];
        }
        $map = self::category_map();
        $created = [];
        $updated = [];
        $skipped = [];
        $photo_queue = [];
        foreach ($rows as $item) {
            $sku = (string) ($item['sku'] ?? '');
            $name = (string) ($item['name'] ?? '');
            if ($sku === '' || $name === '') {
                $skipped[] = ['reason' => 'нет названия или артикула', 'sku' => $sku, 'detail' => $name];
                continue;
            }
            $existing_id = self::find_existing($sku, (string) ($item['guid'] ?? ''), (string) ($item['code'] ?? ''));
            $ours = $existing_id && (
                get_post_meta($existing_id, '_sabona_pb_import', true) === '1'
                || get_post_meta($existing_id, '_sabona_legacy_import', true) === '1'
            );
            if ($existing_id && !$ours) {
                $skipped[] = ['reason' => 'уже есть на сайте, не трогаем', 'sku' => $sku, 'detail' => 'ID ' . $existing_id];
                continue;
            }
            $is_new = !$existing_id;
            $cat_label = trim((string) ($item['category'] ?? ''));
            $term_id = self::pb_term_id($cat_label, $map);
            // Без категории WooCommerce положит товар в категорию по умолчанию («Горшки для цветов») — новый не создаём.
            if (!$term_id && $is_new) {
                $skipped[] = ['reason' => 'категории нет в словаре — товар не создан', 'sku' => $sku, 'detail' => $cat_label !== '' ? $cat_label : '(пусто)'];
                continue;
            }
            $product = $existing_id ? wc_get_product($existing_id) : new WC_Product_Simple();
            if (!$product) {
                $skipped[] = ['reason' => 'no product object', 'sku' => $sku];
                continue;
            }
            $product->set_name($name);
            if ($is_new || $status === 'publish') {
                $product->set_status($status);
            }
            $product->set_catalog_visibility('visible');
            try {
                $product->set_sku($sku);
            } catch (Exception $e) {
                $other = (int) wc_get_product_id_by_sku($sku);
                $skipped[] = ['reason' => 'артикул уже занят другим товаром — строку не трогали', 'sku' => $sku, 'detail' => $other ? 'ID ' . $other : $e->getMessage()];
                continue;
            }
            if (!empty($item['price'])) {
                $product->set_regular_price((string) $item['price']);
            }
            $product->set_manage_stock(false);
            $product->set_stock_status('instock');
            $product->set_backorders('no');

            $parts = [];
            foreach ($item['characteristics'] as $pair) {
                $parts[] = '<p><strong>' . esc_html($pair[0]) . ':</strong> ' . esc_html($pair[1]) . '</p>';
            }
            $product->set_description(implode('', $parts));

            if ($term_id > 0) {
                $product->set_category_ids([$term_id]);
            }

            $id = $product->save();
            if (!$id) {
                $skipped[] = ['reason' => 'save failed', 'sku' => $sku];
                continue;
            }
            update_post_meta($id, '_sabona_pb_import', '1');
            update_post_meta($id, '_sabona_pb_guid', $item['guid'] ?? '');
            update_post_meta($id, '_sabona_pb_code', $item['code'] ?? '');
            update_post_meta($id, '_sabona_pb_photo_hint', $item['photo'] ?? '');
            if (!empty($item['barcode_meta'])) {
                update_post_meta($id, '_global_unique_id', $item['barcode_meta']);
            }
            self::set_acf($id, 'артикул', $sku);
            self::set_acf($id, 'в_наличии', '');
            $desc = self::format_description($item['description'] ?? '');
            if ($desc !== '') {
                self::set_acf($id, 'описание', $desc);
            }
            $photo_url = (string) ($item['photo_url'] ?? '');
            if ($photo_url !== '') {
                update_post_meta($id, '_sabona_pb_photo_url', $photo_url);
                $done = (string) get_post_meta($id, '_sabona_pb_photo_done', true);
                if ($done !== $photo_url || (string) get_post_meta($id, 'ссылка_на_изображения', true) === '') {
                    $photo_queue[] = (int) $id;
                }
            }
            $entry = ['id' => $id, 'sku' => $sku, 'name' => $name, 'edit' => get_edit_post_link($id, '')];
            if ($is_new) {
                $created[] = $entry;
            } else {
                $updated[] = $entry;
            }
        }
        if ($photo_queue) {
            $queue = array_map('intval', (array) get_option(self::OPT_PHOTO_QUEUE, []));
            update_option(self::OPT_PHOTO_QUEUE, array_values(array_unique(array_merge($queue, $photo_queue))), false);
        }
        return [
            'ok' => true,
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'counts' => [
                'created' => count($created),
                'updated' => count($updated),
                'skipped' => count($skipped),
                'photos_queued' => count($photo_queue),
            ],
        ];
    }

    /**
     * Сначала GUID: поле guid от WP All Import и наша метка. У товаров WP All Import артикул бывает пустым
     * (SKU случайный), а один артикул в файлах клиента бывает у разных товаров. Потом SKU, потом код поставщика
     * (черновики v0.1–0.3 создавались с SKU = код поставщика).
     */
    private static function find_existing($sku, $guid, $code)
    {
        if ($guid !== '') {
            $id = self::find_by_meta(['guid', '_sabona_pb_guid'], $guid);
            if ($id) {
                return $id;
            }
        }
        if ($sku !== '') {
            $id = (int) wc_get_product_id_by_sku($sku);
            if ($id) {
                return $id;
            }
        }
        return $code !== '' ? self::find_by_meta(['_sabona_pb_code'], $code) : 0;
    }

    /** Товар (не в корзине) с одним из ключей = значение; при дублях — самый старый. */
    private static function find_by_meta(array $keys, $value)
    {
        $meta = ['relation' => 'OR'];
        foreach ($keys as $key) {
            $meta[] = ['key' => $key, 'value' => (string) $value];
        }
        $found = get_posts([
            'post_type' => 'product',
            'post_status' => 'any',
            'posts_per_page' => 1,
            'fields' => 'ids',
            'orderby' => 'ID',
            'order' => 'ASC',
            'no_found_rows' => true,
            'suppress_filters' => true,
            'meta_query' => $meta,
        ]);
        return $found ? (int) $found[0] : 0;
    }

    /** У найденного товара свой настоящий GUID, и он не тот, что в строке, — значит это другой товар с тем же артикулом. */
    private static function guid_conflict($product_id, $guid)
    {
        if (!self::is_real_guid($guid)) {
            return false;
        }
        $have = array_filter([
            (string) get_post_meta($product_id, 'guid', true),
            (string) get_post_meta($product_id, '_sabona_pb_guid', true),
        ], [__CLASS__, 'is_real_guid']);
        return $have && !in_array($guid, $have, true);
    }

    private static function set_acf($post_id, $name, $value)
    {
        if (function_exists('update_field') && update_field($name, $value, $post_id)) {
            return;
        }
        update_post_meta($post_id, $name, $value);
    }

    public static function is_yandex_disk($url)
    {
        $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
        return (bool) preg_match('/(^|\.)(disk\.yandex\.[a-z]+|disk\.360\.yandex\.[a-z]+|yadi\.sk)$/', $host);
    }

    private static function ya_json($endpoint, array $args)
    {
        $res = wp_remote_get(add_query_arg(array_map('rawurlencode', $args), self::YA_API . $endpoint), ['timeout' => 30]);
        if (is_wp_error($res)) {
            throw new Exception('Яндекс.Диск: ' . $res->get_error_message());
        }
        $code = (int) wp_remote_retrieve_response_code($res);
        $body = json_decode((string) wp_remote_retrieve_body($res), true);
        if ($code !== 200 || !is_array($body)) {
            $msg = is_array($body) && !empty($body['message']) ? ' ' . $body['message'] : '';
            throw new Exception('Яндекс.Диск: HTTP ' . $code . $msg);
        }
        return $body;
    }

    /**
     * Ссылка из файла → список прямых ссылок на картинки.
     * /i/… — один файл, /d/… — папка (берём картинки, сначала с артикулом в имени).
     */
    public static function resolve_photo_sources($url, $sku = '')
    {
        $url = trim((string) $url);
        if (!preg_match('#^https?://#i', $url)) {
            return [];
        }
        if (!self::is_yandex_disk($url)) {
            $name = basename((string) wp_parse_url($url, PHP_URL_PATH));
            return [['url' => $url, 'name' => $name !== '' ? $name : 'photo.jpg']];
        }
        $meta = self::ya_json('', ['public_key' => $url, 'limit' => '200']);
        if (($meta['type'] ?? '') === 'file') {
            $dl = self::ya_json('/download', ['public_key' => $url]);
            return [['url' => (string) $dl['href'], 'name' => (string) ($meta['name'] ?? 'photo.jpg')]];
        }
        $files = [];
        foreach ((array) ($meta['_embedded']['items'] ?? []) as $it) {
            if (($it['type'] ?? '') === 'file' && strpos((string) ($it['mime_type'] ?? ''), 'image/') === 0) {
                $files[] = $it;
            }
        }
        usort($files, function ($a, $b) use ($sku) {
            $sa = ($sku !== '' && strpos((string) $a['name'], $sku) !== false) ? 0 : 1;
            $sb = ($sku !== '' && strpos((string) $b['name'], $sku) !== false) ? 0 : 1;
            return $sa !== $sb ? $sa - $sb : strnatcasecmp((string) $a['name'], (string) $b['name']);
        });
        $out = [];
        foreach (array_slice($files, 0, self::PHOTOS_PER_PRODUCT) as $it) {
            $href = (string) ($it['file'] ?? '');
            if ($href === '') {
                $dl = self::ya_json('/download', ['public_key' => $url, 'path' => (string) $it['path']]);
                $href = (string) $dl['href'];
            }
            $out[] = ['url' => $href, 'name' => (string) $it['name']];
        }
        return $out;
    }

    private static function wpai_dir()
    {
        $upload = wp_upload_dir();
        $dir = trailingslashit($upload['basedir']) . 'wpallimport/files/';
        if (!wp_mkdir_p($dir)) {
            throw new Exception('нет папки ' . $dir);
        }
        return $dir;
    }

    /** Скачивает картинку, ужимает до 1200px и кладёт в uploads/wpallimport/files/ (оттуда фото берёт тема). */
    private static function fetch_to_wpai($src, $base, $ext)
    {
        $tmp = download_url($src, 90);
        if (is_wp_error($tmp)) {
            throw new Exception('скачивание: ' . $tmp->get_error_message());
        }
        $dir = self::wpai_dir();
        $editor = wp_get_image_editor($tmp);
        if (!is_wp_error($editor)) {
            $editor->resize(self::PHOTO_MAX_PX, self::PHOTO_MAX_PX, false);
            $editor->set_quality(82);
            $saved = $editor->save($dir . $base . '.jpg', 'image/jpeg');
            @unlink($tmp);
            if (is_wp_error($saved)) {
                throw new Exception('сохранение: ' . $saved->get_error_message());
            }
            return $base . '.jpg';
        }
        $file = $base . '.' . $ext;
        if (!@copy($tmp, $dir . $file)) {
            @unlink($tmp);
            throw new Exception('не удалось записать ' . $file);
        }
        @unlink($tmp);
        return $file;
    }

    private static function thumbnail_from_file($path, $product_id, $alt)
    {
        $tmp = wp_tempnam(basename($path));
        if (!$tmp || !@copy($path, $tmp)) {
            return 0;
        }
        $att = media_handle_sideload(['name' => basename($path), 'tmp_name' => $tmp], $product_id, $alt);
        if (is_wp_error($att)) {
            @unlink($tmp);
            return 0;
        }
        update_post_meta($att, '_wp_attachment_image_alt', $alt);
        return (int) $att;
    }

    public static function attach_photos($product_id)
    {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $product = wc_get_product($product_id);
        $url = (string) get_post_meta($product_id, '_sabona_pb_photo_url', true);
        if (!$product || $url === '') {
            return ['status' => 'skip', 'msg' => 'нет ссылки на фото'];
        }
        if ((string) get_post_meta($product_id, '_sabona_pb_photo_done', true) === $url
            && (string) get_post_meta($product_id, 'ссылка_на_изображения', true) !== '') {
            return ['status' => 'skip', 'msg' => 'фото уже загружены'];
        }
        $sku = (string) $product->get_sku();
        $code = (string) get_post_meta($product_id, '_sabona_pb_code', true);
        $sources = self::resolve_photo_sources($url, $code !== '' ? $code : $sku);
        if (!$sources) {
            return ['status' => 'error', 'msg' => 'по ссылке нет картинок'];
        }
        $base = 'pb-' . sanitize_file_name($sku !== '' ? $sku : (string) $product_id);
        $files = [];
        $errors = [];
        foreach ($sources as $n => $src) {
            $ext = strtolower(pathinfo($src['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                $ext = 'jpg';
            }
            try {
                $files[] = self::fetch_to_wpai($src['url'], $base . '-' . ($n + 1), $ext);
            } catch (Exception $e) {
                $errors[] = $e->getMessage();
            }
        }
        if (!$files) {
            return ['status' => 'error', 'msg' => implode('; ', array_unique($errors))];
        }
        self::set_acf($product_id, 'ссылка_на_изображения', implode(',', $files));
        if (!$product->get_image_id()) {
            $alt = $product->get_name() . ' оптом в Симферополе';
            $att = self::thumbnail_from_file(self::wpai_dir() . $files[0], $product_id, $alt);
            if ($att) {
                $product->set_image_id($att);
                $product->save();
            }
        }
        update_post_meta($product_id, '_sabona_pb_photo_done', $url);
        return ['status' => 'ok', 'count' => count($files), 'msg' => $errors ? 'часть не скачалась: ' . implode('; ', array_unique($errors)) : ''];
    }

    public static function ajax_photos_batch()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Недостаточно прав.', 403);
        }
        check_ajax_referer('sabona_pb_photos', 'nonce');
        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }
        $queue = array_values(array_filter(array_map('intval', (array) get_option(self::OPT_PHOTO_QUEUE, []))));
        $batch = array_splice($queue, 0, self::PHOTO_BATCH);
        update_option(self::OPT_PHOTO_QUEUE, $queue, false);
        $log = [];
        foreach ($batch as $pid) {
            try {
                $r = self::attach_photos($pid);
            } catch (\Throwable $e) {
                $r = ['status' => 'error', 'msg' => $e->getMessage()];
            }
            $r['id'] = $pid;
            $r['sku'] = (string) get_post_meta($pid, '_sku', true);
            $log[] = $r;
        }
        wp_send_json_success(['left' => count($queue), 'log' => $log]);
    }

    /** «Родитель → Категория» для превью. */
    private static function term_path_name($term_id)
    {
        $idx = self::cat_index();
        $out = [];
        $guard = 0;
        $term_id = (int) $term_id;
        while ($term_id && isset($idx['by_id'][$term_id]) && $guard++ < 20) {
            $t = $idx['by_id'][$term_id];
            array_unshift($out, $t->name);
            $term_id = (int) $t->parent;
        }
        return implode(' → ', $out);
    }

    /** Пропуски и предупреждения импорта: по причинам, с примерами. */
    private static function render_report(array $result)
    {
        foreach (['skipped' => 'Пропущено', 'warnings' => 'Предупреждения'] as $key => $title) {
            if (empty($result[$key])) {
                continue;
            }
            $groups = [];
            foreach ((array) $result[$key] as $r) {
                $detail = isset($r['detail']) ? (string) $r['detail'] : '';
                $groups[(string) ($r['reason'] ?? '')][] = trim((string) ($r['sku'] ?? '') . ($detail !== '' ? ' — ' . $detail : ''));
            }
            echo '<p><strong>' . esc_html($title) . ':</strong></p><ul style="list-style:disc;margin-left:20px">';
            foreach ($groups as $reason => $list) {
                $uniq = array_values(array_unique($list));
                echo '<li>' . esc_html($reason) . ': <strong>' . count($list) . '</strong><br><small>'
                    . esc_html(implode('; ', array_slice($uniq, 0, 15))) . (count($uniq) > 15 ? ' …' : '') . '</small></li>';
            }
            echo '</ul>';
        }
    }

    public static function render()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die('Недостаточно прав.');
        }
        $error = isset($_GET['error']) ? sanitize_text_field(wp_unslash($_GET['error'])) : '';
        $preview = get_transient('sabona_pb_import_preview_' . get_current_user_id());
        $result = get_transient('sabona_pb_import_result_' . get_current_user_id());
        $legacy_preview = get_transient('sabona_legacy_import_preview_' . get_current_user_id());
        $legacy_result = get_transient('sabona_legacy_import_result_' . get_current_user_id());
        $map = self::category_map();
        $photo_left = count(array_filter(array_map('intval', (array) get_option(self::OPT_PHOTO_QUEUE, []))));
        ?>
        <div class="wrap">
            <h1>Импорт товаров (MVP 0.7.2)</h1>
            <?php if ($error) : ?>
                <div class="notice notice-error"><p><?php echo esc_html($error === 'nofile' ? 'Файл не выбран.' : ($error === 'nopreview' ? 'Сначала превью.' : $error)); ?></p></div>
            <?php endif; ?>

            <hr>
            <h2>А. Новинки поставщика (ПБ и похожие)</h2>
            <p>Файл поставщика с колонками вроде «Код», «Номенклатура», «Ссылка на фото», «Цена с НДС». Колонки плагин узнаёт сам, фото тянет с Яндекс.Диска.</p>
            <p><strong>Файл старого шаблона (GUID, Раздел 1–4) сюда не грузить — только в блок «Б» ниже.</strong> Позиции, чьей категории нет в словаре, не создаются.</p>
            <?php if ($result && !empty($result['ok'])) : ?>
                <div class="notice notice-success"><p>ПБ: создано <?php echo (int) $result['counts']['created']; ?>, обновлено <?php echo (int) $result['counts']['updated']; ?>, пропущено <?php echo (int) $result['counts']['skipped']; ?>, фото в очередь: <?php echo (int) ($result['counts']['photos_queued'] ?? 0); ?>.</p></div>
                <?php self::render_report($result); ?>
                <?php if (!empty($result['created'])) : ?>
                    <ul><?php foreach (array_slice($result['created'], 0, 40) as $row) : ?>
                        <li><a href="<?php echo esc_url($row['edit']); ?>"><?php echo esc_html($row['sku'] . ' — ' . $row['name']); ?></a></li>
                    <?php endforeach; ?></ul>
                <?php endif; ?>
            <?php endif; ?>

            <h3>Загрузка файла ПБ</h3>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data">
                <input type="hidden" name="action" value="sabona_pb_import_preview">
                <?php wp_nonce_field('sabona_pb_import_preview'); ?>
                <p><input type="file" name="pb_file" accept=".xls,.xlsx,.csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" required></p>
                <p><button class="button button-primary">Разобрать файл ПБ</button></p>
            </form>

            <?php if ($photo_left > 0) : ?>
                <h2>Фото с Яндекс.Диска</h2>
                <p>В очереди товаров: <strong id="spb-left"><?php echo (int) $photo_left; ?></strong>. Первое фото станет главным, остальные — в галерею (до <?php echo (int) self::PHOTOS_PER_PRODUCT; ?> шт.).</p>
                <p><button type="button" class="button button-primary" id="spb-run">Подтянуть фото</button></p>
                <ol id="spb-log" style="max-height:320px;overflow:auto"></ol>
                <script>
                (function () {
                    var btn = document.getElementById('spb-run');
                    var left = document.getElementById('spb-left');
                    var log = document.getElementById('spb-log');
                    var nonce = <?php echo wp_json_encode(wp_create_nonce('sabona_pb_photos')); ?>;
                    function add(text) {
                        var li = document.createElement('li');
                        li.textContent = text;
                        log.appendChild(li);
                        log.scrollTop = log.scrollHeight;
                    }
                    function step() {
                        var fd = new FormData();
                        fd.append('action', 'sabona_pb_photos_batch');
                        fd.append('nonce', nonce);
                        fetch(ajaxurl, { method: 'POST', body: fd, credentials: 'same-origin' })
                            .then(function (r) { return r.json(); })
                            .then(function (j) {
                                if (!j || !j.success) {
                                    add('Ошибка: ' + (j && j.data ? j.data : 'нет ответа'));
                                    btn.disabled = false;
                                    return;
                                }
                                j.data.log.forEach(function (e) {
                                    var t = (e.sku || e.id) + ': ';
                                    t += e.status === 'ok' ? 'фото ' + e.count + (e.msg ? ' (' + e.msg + ')' : '') : (e.msg || e.status);
                                    add(t);
                                });
                                left.textContent = j.data.left;
                                if (j.data.left > 0) {
                                    step();
                                } else {
                                    add('Готово');
                                    btn.disabled = false;
                                }
                            })
                            .catch(function (err) {
                                add('Сбой запроса: ' + err + '. Нажмите ещё раз — продолжит с места.');
                                btn.disabled = false;
                            });
                    }
                    btn.addEventListener('click', function () {
                        btn.disabled = true;
                        step();
                    });
                })();
                </script>
            <?php endif; ?>

            <h2>Словарь категорий</h2>
            <table class="widefat striped" style="max-width:640px"><thead><tr><th>ПБ</th><th>Категория сайта</th></tr></thead><tbody>
            <?php foreach ($map as $label => $term_id) :
                $t = get_term((int) $term_id, 'product_cat'); ?>
                <tr><td><?php echo esc_html($label); ?></td><td><?php echo (int) $term_id; ?><?php echo ($t && !is_wp_error($t)) ? ' — ' . esc_html($t->name) : ''; ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>

            <?php if ($preview) : ?>
                <h3>Превью ПБ: <?php echo esc_html($preview['source_name']); ?> (<?php echo (int) $preview['total']; ?>)</h3>
                <table class="widefat striped" style="max-width:720px"><thead><tr><th>Поле</th><th>#</th><th>Заголовок</th></tr></thead><tbody>
                <?php foreach ($preview['column_map'] as $field => $idx) : ?>
                    <tr><td><code><?php echo esc_html($field); ?></code></td><td><?php echo (int) $idx; ?></td><td><?php echo esc_html($preview['headers'][$idx] ?? ''); ?></td></tr>
                <?php endforeach; ?>
                </tbody></table>
                <?php if (!empty($preview['unmapped'])) : ?>
                    <p>Не сопоставлены: <?php echo esc_html(implode(', ', wp_list_pluck($preview['unmapped'], 'header'))); ?></p>
                <?php endif; ?>
                <?php if (!empty($preview['cat_missing'])) :
                    $bits = [];
                    foreach ($preview['cat_missing'] as $label => $n) {
                        $bits[] = '«' . $label . '» — ' . (int) $n;
                    } ?>
                    <div class="notice notice-warning inline"><p><strong><?php echo (int) array_sum($preview['cat_missing']); ?> из <?php echo (int) $preview['total']; ?> позиций — категории нет в словаре</strong>: новые из них не создадутся, уже созданные этим импортом обновятся без смены категории. <?php echo esc_html(implode('; ', $bits)); ?></p></div>
                <?php endif; ?>
                <table class="widefat striped"><thead><tr><th>SKU (штрихкод)</th><th>Название</th><th>Цена</th><th>Кат.</th><th>Фото</th><th>Описание</th><th>Характеристики</th></tr></thead><tbody>
                <?php foreach ($preview['rows'] as $row) :
                    $bits = [];
                    foreach ($row['characteristics'] as $p) {
                        $bits[] = $p[0] . ': ' . $p[1];
                    } ?>
                    <tr>
                        <td><?php echo esc_html($row['sku']); ?></td>
                        <td><?php echo esc_html($row['name']); ?></td>
                        <td><?php echo esc_html((string) $row['price']); ?></td>
                        <td><?php $tid = self::pb_term_id($row['category'], $map);
                            echo esc_html($row['category'] . ($tid ? ' → ' . self::term_path_name($tid) : ' — нет в словаре')); ?></td>
                        <td><?php if (!empty($row['photo_url'])) : ?><a href="<?php echo esc_url($row['photo_url']); ?>" target="_blank" rel="noopener"><?php echo self::is_yandex_disk($row['photo_url']) ? 'Я.Диск' : 'ссылка'; ?></a><?php else : ?>—<?php endif; ?></td>
                        <td><?php echo $row['description'] !== '' ? esc_html(mb_substr($row['description'], 0, 80)) . '…' : '—'; ?></td>
                        <td><?php echo esc_html(implode('; ', $bits)); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody></table>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return confirm('Импортировать позиции ПБ из превью?');">
                    <input type="hidden" name="action" value="sabona_pb_import_run">
                    <?php wp_nonce_field('sabona_pb_import_run'); ?>
                    <p><label>Статус <select name="product_status"><option value="draft" selected>Черновик</option><option value="publish">Опубликовать</option></select></label></p>
                    <p class="description">SKU и артикул = штрихкод, код поставщика дописывается в конец названия. Описание — в блок описания. Старые товары сайта не трогаем. Фото — кнопкой выше.</p>
                    <p><button class="button button-primary">Импортировать ПБ: <?php echo (int) $preview['total']; ?> позиций</button></p>
                </form>
            <?php endif; ?>

            <hr style="margin:40px 0">
            <h2>Б. Старый шаблон (макросы Стаса)</h2>
            <p>Отдельный файл. Колонки: <strong>Артикул, Фото, GUID*, Описание, Номенклатура*, Цена, Характеристики, Раздел 1–4</strong>. Фото — имена файлов из <code>/uploads/wpallimport/files/</code> или ссылка на Я.Диск. Колонки узнаёт по названиям, порядок колонок не важен. Категории ищет по названиям разделов; новый товар, чей раздел на сайте не найден, не создаётся. Товар узнаёт по GUID, потом по артикулу. «Скрыть» = true → черновик.</p>
            <?php if ($legacy_result && !empty($legacy_result['ok'])) : ?>
                <div class="notice notice-success"><p>Старый шаблон<?php echo !empty($legacy_result['source_name']) ? ' («' . esc_html($legacy_result['source_name']) . '»)' : ''; ?>: создано <?php echo (int) $legacy_result['counts']['created']; ?>, обновлено <?php echo (int) $legacy_result['counts']['updated']; ?>, пропущено <?php echo (int) $legacy_result['counts']['skipped']; ?>, предупреждений <?php echo (int) ($legacy_result['counts']['warnings'] ?? 0); ?>, фото в очередь: <?php echo (int) ($legacy_result['counts']['photos_queued'] ?? 0); ?><?php echo !empty($legacy_result['update_existing']) ? ' · с обновлением существующих' : ''; ?>.</p></div>
                <?php self::render_report($legacy_result); ?>
                <?php if (!empty($legacy_result['created'])) : ?>
                    <p><strong>Созданные (первые 40):</strong></p>
                    <ul><?php foreach (array_slice($legacy_result['created'], 0, 40) as $row) : ?>
                        <li><a href="<?php echo esc_url($row['edit']); ?>"><?php echo esc_html($row['sku'] . ' — ' . $row['name']); ?></a></li>
                    <?php endforeach; ?></ul>
                <?php endif; ?>
                <?php if (!empty($legacy_result['updated'])) : ?>
                    <p><strong>Обновлённые (первые 40):</strong></p>
                    <ul><?php foreach (array_slice($legacy_result['updated'], 0, 40) as $row) : ?>
                        <li><a href="<?php echo esc_url($row['edit']); ?>"><?php echo esc_html($row['sku'] . ' — ' . $row['name']); ?></a></li>
                    <?php endforeach; ?></ul>
                <?php endif; ?>
            <?php endif; ?>

            <h3>Загрузка старого шаблона</h3>
            <p>Файл Excel/CSV как есть — макросы и XML не нужны. Можно сразу импортировать или сначала посмотреть превью.</p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data" style="max-width:720px;padding:12px 16px;border:1px solid #c3c4c7;background:#fff;margin-bottom:16px">
                <input type="hidden" name="action" value="sabona_legacy_import_direct">
                <?php wp_nonce_field('sabona_legacy_import_direct'); ?>
                <p><input type="file" name="legacy_file" accept=".xls,.xlsx,.csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" required></p>
                <p><label>Статус новых товаров <select name="product_status"><option value="draft" selected>Черновик</option><option value="publish">Опубликовать</option></select></label></p>
                <p><label><input type="checkbox" name="update_existing" value="1" checked> Обновлять товары, которые уже есть на сайте (по артикулу)</label></p>
                <p>
                    <button class="button button-primary" onclick="return confirm('Загрузить файл как есть и сразу импортировать? На большом файле это может занять несколько минут.');">Загрузить как есть и импортировать</button>
                </p>
            </form>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data">
                <input type="hidden" name="action" value="sabona_legacy_import_preview">
                <?php wp_nonce_field('sabona_legacy_import_preview'); ?>
                <p><input type="file" name="legacy_file" accept=".xls,.xlsx,.csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" required></p>
                <p><button class="button">Только разобрать и показать превью</button></p>
            </form>

            <?php if ($legacy_preview) : ?>
                <h3>Превью старого шаблона: <?php echo esc_html($legacy_preview['source_name']); ?> (<?php echo (int) $legacy_preview['total']; ?>)</h3>
                <table class="widefat striped" style="max-width:720px"><thead><tr><th>Поле</th><th>#</th><th>Заголовок</th></tr></thead><tbody>
                <?php foreach ($legacy_preview['column_map'] as $field => $idx) : ?>
                    <tr><td><code><?php echo esc_html($field); ?></code></td><td><?php echo (int) $idx; ?></td><td><?php echo esc_html($legacy_preview['headers'][$idx] ?? ''); ?></td></tr>
                <?php endforeach; ?>
                </tbody></table>
                <?php if (!empty($legacy_preview['unmapped'])) : ?>
                    <p>Не сопоставлены: <?php echo esc_html(implode(', ', wp_list_pluck($legacy_preview['unmapped'], 'header'))); ?></p>
                <?php endif; ?>
                <?php
                $cat_report = (array) ($legacy_preview['cat_report'] ?? []);
                $bad = [];
                $part = [];
                foreach ($cat_report as $p => $r) {
                    $p = $p !== '' ? $p : '(разделы пустые)';
                    if (!$r['id']) {
                        $bad[] = $p . ' — ' . (int) $r['rows'];
                    } elseif ($r['missing']) {
                        $part[] = $p . ' → «' . self::term_path_name($r['id']) . '» — ' . (int) $r['rows'];
                    }
                }
                if ($bad) : ?>
                    <div class="notice notice-error inline"><p><strong>Раздел не найден на сайте</strong> — новые товары из этих строк не создадутся, у существующих категории не изменятся: <?php echo esc_html(implode('; ', $bad)); ?></p></div>
                <?php endif;
                if ($part) : ?>
                    <div class="notice notice-warning inline"><p><strong>Раздел найден не до конца</strong> — товар ляжет в ближайшую найденную категорию: <?php echo esc_html(implode('; ', $part)); ?></p></div>
                <?php endif; ?>
                <?php if ($cat_report) : ?>
                    <details style="margin:8px 0"><summary>Все разделы файла → категории сайта (<?php echo count($cat_report); ?>)</summary>
                        <table class="widefat striped" style="max-width:960px"><thead><tr><th>Разделы в файле</th><th>Категория сайта</th><th>Строк</th></tr></thead><tbody>
                        <?php foreach ($cat_report as $p => $r) : ?>
                            <tr><td><?php echo esc_html($p !== '' ? $p : '(пусто)'); ?></td><td><?php echo $r['id'] ? esc_html(self::term_path_name($r['id'])) . ($r['missing'] ? ' <em>(не до конца)</em>' : '') : '<strong>не найдено</strong>'; ?></td><td><?php echo (int) $r['rows']; ?></td></tr>
                        <?php endforeach; ?>
                        </tbody></table>
                    </details>
                <?php endif; ?>
                <table class="widefat striped"><thead><tr><th>Артикул</th><th>Название</th><th>Цена</th><th>Разделы</th><th>Категория сайта</th><th>Фото</th><th>Описание</th><th>Хар-ки</th></tr></thead><tbody>
                <?php foreach ($legacy_preview['rows'] as $row) :
                    $bits = [];
                    foreach ($row['characteristics'] as $p) {
                        $bits[] = $p[0] . ': ' . $p[1];
                    }
                    $path = !empty($row['category_path']) ? implode(' → ', $row['category_path']) : $row['category'];
                    $photo_cell = !empty($row['photo_url'])
                        ? '<a href="' . esc_url($row['photo_url']) . '" target="_blank" rel="noopener">Я.Диск</a>'
                        : esc_html($row['photo_files'] !== '' ? $row['photo_files'] : '—');
                    ?>
                    <tr>
                        <td><?php echo esc_html($row['sku']); ?></td>
                        <td><?php echo esc_html($row['name']); ?></td>
                        <td><?php echo esc_html((string) $row['price']); ?></td>
                        <td><?php echo esc_html($path); ?></td>
                        <td><?php $r = $cat_report[implode(' → ', (array) $row['category_path'])] ?? null;
                            echo ($r && $r['id']) ? esc_html(self::term_path_name($r['id'])) : '<strong>не найдено</strong>'; ?></td>
                        <td><?php echo $photo_cell; ?></td>
                        <td><?php echo $row['description'] !== '' ? esc_html(mb_substr(wp_strip_all_tags($row['description']), 0, 80)) . '…' : '—'; ?></td>
                        <td><?php echo $bits ? esc_html(implode('; ', array_slice($bits, 0, 3))) : ($row['chars_html'] !== '' ? 'HTML' : '—'); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody></table>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="var u=this.querySelector('[name=update_existing]'); return confirm(u && u.checked ? 'Обновить существующие товары по артикулу и создать новые? Опубликованные не уйдут в черновик.' : 'Импортировать только новые (существующие пропустить)?');">
                    <input type="hidden" name="action" value="sabona_legacy_import_run">
                    <?php wp_nonce_field('sabona_legacy_import_run'); ?>
                    <p><label>Статус новых товаров <select name="product_status"><option value="draft" selected>Черновик</option><option value="publish">Опубликовать</option></select></label></p>
                    <p><label><input type="checkbox" name="update_existing" value="1"> Обновлять товары, которые уже есть на сайте (по артикулу)</label></p>
                    <p class="description">Артикул = SKU. Фото по имени файла → поле темы. Описание и характеристики — из шаблона. Без галочки существующие пропускаются; с галочкой — обновляются название, цена, описание, характеристики, категории, фото, наличие. «Скрыть» = true уводит товар в черновик. Колонка «Статус наличия» решает витрину: instock очищает поле «в_наличии» («В наличии»), available to order пишет туда цену («Под заказ»). Цифра в колонке «Наличие» не перебивает статус, цена в этой колонке флагом не считается.</p>
                    <p><button class="button button-primary">Импортировать старый шаблон: <?php echo (int) $legacy_preview['total']; ?> позиций</button></p>
                </form>
            <?php endif; ?>
        </div>
        <?php
    }
}

Sabona_PB_Import_MVP::init();
