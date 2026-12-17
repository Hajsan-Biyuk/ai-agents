<?php
/**
 * Plugin Name: Sabona PB Import (MVP)
 * Description: Excel/CSV новинок ПБ + отдельный импорт старого шаблона Стаса. Автомап колонок, фото с Яндекс.Диска / локальные имена.
 * Version: 0.6.4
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
            'Уборка' => 473,
            'Хранение' => 412,
        ];
    }

    public static function category_map()
    {
        $saved = get_option(self::OPT_CAT_MAP, null);
        return (is_array($saved) && $saved) ? $saved : self::default_category_map();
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
        return [
            'sku' => ['код', 'артикул', 'articul', 'sku', 'code'],
            'name' => ['номенклатура', 'название', 'наименование', 'name', 'title', 'товар'],
            'price' => ['цена с ндс', 'цена', 'price'],
            'category' => ['категория', 'раздел', 'группа', 'category'],
            'color' => ['цвет', 'color'],
            'size' => ['размер изделия , дхшхв', 'размер изделия', 'размер', 'габариты', 'дхшхв', 'size'],
            'pack_qty' => ['кол-во в упаковке', 'количество в упаковке', 'в упаковке', 'упаковка', 'pack'],
            'barcode' => ['штрихкод', 'штрих-код', 'barcode', 'ean'],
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

    public static function map_rows(array $headers, array $rows)
    {
        $norm = [];
        foreach ($headers as $i => $h) {
            $norm[$i] = self::norm_header($h);
        }
        $column_map = [];
        $used = [];
        foreach (self::synonyms() as $field => $syns) {
            foreach ($norm as $i => $nh) {
                if (isset($used[$i]) || $nh === '') {
                    continue;
                }
                foreach ($syns as $syn) {
                    if ($nh === $syn || mb_strpos($nh, $syn) !== false) {
                        $column_map[$field] = $i;
                        $used[$i] = true;
                        break 2;
                    }
                }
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
        $price_raw = str_replace([' ', ','], ['', '.'], self::cell($row, $map, 'price'));
        $price = is_numeric($price_raw) ? round((float) $price_raw, 2) : 0;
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
            $mapped = self::map_rows($parsed['headers'], $parsed['rows']);
        } catch (Exception $e) {
            wp_safe_redirect(add_query_arg(['page' => 'sabona-pb-import', 'error' => rawurlencode($e->getMessage())], admin_url('admin.php')));
            exit;
        }
        set_transient('sabona_pb_import_preview_' . get_current_user_id(), [
            'headers' => $parsed['headers'],
            'column_map' => $mapped['column_map'],
            'unmapped' => $mapped['unmapped'],
            'rows' => array_slice($mapped['rows'], 0, 25),
            'total' => count($mapped['rows']),
            'all_rows' => $mapped['rows'],
            'source_name' => sanitize_file_name($file['name']),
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
        $result = self::import($preview['all_rows'], $status);
        set_transient('sabona_pb_import_result_' . get_current_user_id(), $result, HOUR_IN_SECONDS);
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
        if (!isset($column_map['sku']) || !isset($column_map['name'])) {
            throw new Exception('Это не старый шаблон: нужны колонки «Артикул» и «Номенклатура».');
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
        $price_raw = str_replace([' ', ','], ['', '.'], self::cell($row, $map, 'price'));
        $price = is_numeric($price_raw) ? round((float) $price_raw, 2) : 0;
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
        // 3) единственный термин с таким именем
        $all = [];
        foreach ($norm_names as $nn) {
            foreach ($idx['by_norm'][$nn] ?? [] as $t) {
                $all[$t->term_id] = $t;
            }
        }
        if (count($all) === 1) {
            return (int) reset($all)->term_id;
        }
        // 4) если несколько — берём с parent=0 при старте пути, иначе самый «глубокий» среди детей prefer_root
        if (!$parent_id) {
            foreach ($all as $t) {
                if (!(int) $t->parent) {
                    return (int) $t->term_id;
                }
            }
        }
        return $all ? (int) reset($all)->term_id : 0;
    }

    /**
     * Путь Раздел2→3→4 из старого шаблона → ID категории сайта.
     * Алиасы: «Товары для дома»→текстиль; под пластиком «Хранение/Для кухни…»→«Пластиковые изделия…».
     */
    public static function resolve_category_path(array $path)
    {
        if (!$path) {
            return 0;
        }
        $idx = self::cat_index();
        if (!$idx['by_id']) {
            return 0;
        }
        $parent = 0;
        $found = 0;
        $root = 0;
        foreach ($path as $name) {
            $name = trim((string) $name);
            if ($name === '' || self::norm_cat($name) === 'каталог') {
                continue;
            }
            $aliases = self::cat_segment_aliases($name, $parent, $idx);
            $id = self::cat_pick($aliases, $parent, $idx, $root);
            if (!$id) {
                continue;
            }
            $found = $id;
            $parent = $id;
            if (!$root) {
                $root = $id;
            }
        }
        return $found;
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
        $photo_queue = [];
        foreach ($rows as $item) {
            $sku = (string) ($item['sku'] ?? '');
            $name = (string) ($item['name'] ?? '');
            if ($sku === '' || $name === '') {
                $skipped[] = ['reason' => 'нет sku/name', 'item' => $item];
                continue;
            }
            $existing_id = self::find_existing($sku, (string) ($item['guid'] ?? ''), (string) ($item['code'] ?? ''));
            $ours = $existing_id && (
                get_post_meta($existing_id, '_sabona_pb_import', true) === '1'
                || get_post_meta($existing_id, '_sabona_legacy_import', true) === '1'
            );
            if ($existing_id && !$ours && !$update_existing) {
                $skipped[] = ['reason' => 'уже есть на сайте (ID ' . $existing_id . '), не трогаем', 'sku' => $sku];
                continue;
            }
            $is_new = !$existing_id;
            $product = $existing_id ? wc_get_product($existing_id) : new WC_Product_Simple();
            if (!$product) {
                $skipped[] = ['reason' => 'no product object', 'sku' => $sku];
                continue;
            }
            $product->set_name($name);
            // Новые — выбранный статус. Уже опубликованные при обновлении не уводим в черновик.
            if ($is_new) {
                $product->set_status($status);
            } elseif ($status === 'publish') {
                $product->set_status('publish');
            }
            $product->set_catalog_visibility('visible');
            try {
                $product->set_sku($sku);
            } catch (Exception $e) {
                $skipped[] = ['reason' => 'sku: ' . $e->getMessage(), 'sku' => $sku];
                continue;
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

            $term_id = self::resolve_category_path((array) ($item['category_path'] ?? []));
            if ($term_id > 0) {
                $product->set_category_ids([$term_id]);
            }

            $id = $product->save();
            if (!$id) {
                $skipped[] = ['reason' => 'save failed', 'sku' => $sku];
                continue;
            }
            update_post_meta($id, '_sabona_legacy_import', '1');
            update_post_meta($id, '_sabona_pb_guid', $item['guid'] ?? '');
            update_post_meta($id, '_sabona_pb_photo_hint', $item['photo'] ?? '');
            if (!empty($item['barcode_meta'])) {
                update_post_meta($id, '_global_unique_id', $item['barcode_meta']);
            }
            self::set_acf($id, 'артикул', $sku);
            if (!empty($item['on_order'])) {
                self::set_acf($id, 'в_наличии', (string) ($item['price'] ?: '1'));
            } else {
                self::set_acf($id, 'в_наличии', '');
            }
            if (!empty($item['hide'])) {
                self::set_acf($id, 'skryt', $item['hide']);
            }
            $desc_raw = (string) ($item['description'] ?? '');
            if ($desc_raw !== '') {
                $desc = (strpos($desc_raw, '<') !== false) ? wp_kses_post($desc_raw) : self::format_description($desc_raw);
                self::set_acf($id, 'описание', $desc);
            }
            $photo_files = (string) ($item['photo_files'] ?? '');
            if ($photo_files !== '') {
                self::set_acf($id, 'ссылка_на_изображения', $photo_files);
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
                $skipped[] = ['reason' => 'нет sku/name', 'item' => $item];
                continue;
            }
            $existing_id = self::find_existing($sku, (string) ($item['guid'] ?? ''), (string) ($item['code'] ?? ''));
            $ours = $existing_id && (
                get_post_meta($existing_id, '_sabona_pb_import', true) === '1'
                || get_post_meta($existing_id, '_sabona_legacy_import', true) === '1'
            );
            if ($existing_id && !$ours) {
                $skipped[] = ['reason' => 'уже есть на сайте (ID ' . $existing_id . '), не трогаем', 'sku' => $sku];
                continue;
            }
            $is_new = !$existing_id;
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
                $skipped[] = ['reason' => 'sku: ' . $e->getMessage(), 'sku' => $sku];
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

            $label = trim((string) ($item['category'] ?? ''));
            $term_id = 0;
            if ($label !== '') {
                foreach ($map as $k => $tid) {
                    if (mb_strtolower($k) === mb_strtolower($label)) {
                        $term_id = (int) $tid;
                        break;
                    }
                }
            }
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

    /** По SKU (штрихкод), затем по нашим меткам — черновики v0.1–0.3 создавались с SKU = код поставщика. */
    private static function find_existing($sku, $guid, $code)
    {
        $id = (int) wc_get_product_id_by_sku($sku);
        if ($id) {
            return $id;
        }
        $meta = [];
        if ($guid !== '') {
            $meta[] = ['key' => '_sabona_pb_guid', 'value' => $guid];
        }
        if ($code !== '') {
            $meta[] = ['key' => '_sabona_pb_code', 'value' => $code];
        }
        if (!$meta) {
            return 0;
        }
        $meta['relation'] = 'OR';
        $found = get_posts([
            'post_type' => 'product',
            'post_status' => 'any',
            'posts_per_page' => 1,
            'fields' => 'ids',
            'meta_query' => $meta,
        ]);
        return $found ? (int) $found[0] : 0;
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
            <h1>Импорт товаров (MVP 0.6.4)</h1>
            <?php if ($error) : ?>
                <div class="notice notice-error"><p><?php echo esc_html($error === 'nofile' ? 'Файл не выбран.' : ($error === 'nopreview' ? 'Сначала превью.' : $error)); ?></p></div>
            <?php endif; ?>

            <hr>
            <h2>А. Новинки поставщика (ПБ и похожие)</h2>
            <p>Файл поставщика с колонками вроде «Код», «Номенклатура», «Ссылка на фото», «Цена с НДС». Колонки плагин узнаёт сам, фото тянет с Яндекс.Диска.</p>
            <?php if ($result && !empty($result['ok'])) : ?>
                <div class="notice notice-success"><p>ПБ: создано <?php echo (int) $result['counts']['created']; ?>, обновлено <?php echo (int) $result['counts']['updated']; ?>, пропущено <?php echo (int) $result['counts']['skipped']; ?>, фото в очередь: <?php echo (int) ($result['counts']['photos_queued'] ?? 0); ?>.</p></div>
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
                        <td><?php echo esc_html($row['category']); ?></td>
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
            <p>Отдельный файл. Колонки: <strong>Артикул, Фото, GUID*, Описание, Номенклатура*, Цена, Характеристики, Раздел 1–4</strong>. Фото — имена файлов из <code>/uploads/wpallimport/files/</code> или ссылка на Я.Диск. Категории ищет по названиям разделов.</p>
            <?php if ($legacy_result && !empty($legacy_result['ok'])) : ?>
                <div class="notice notice-success"><p>Старый шаблон<?php echo !empty($legacy_result['source_name']) ? ' («' . esc_html($legacy_result['source_name']) . '»)' : ''; ?>: создано <?php echo (int) $legacy_result['counts']['created']; ?>, обновлено <?php echo (int) $legacy_result['counts']['updated']; ?>, пропущено <?php echo (int) $legacy_result['counts']['skipped']; ?>, фото в очередь: <?php echo (int) ($legacy_result['counts']['photos_queued'] ?? 0); ?><?php echo !empty($legacy_result['update_existing']) ? ' · с обновлением существующих' : ''; ?>.</p></div>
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
                <table class="widefat striped"><thead><tr><th>Артикул</th><th>Название</th><th>Цена</th><th>Разделы</th><th>Фото</th><th>Описание</th><th>Хар-ки</th></tr></thead><tbody>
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
                    <p class="description">Артикул = SKU. Фото по имени файла → поле темы. Описание и характеристики — из шаблона. Без галочки существующие пропускаются; с галочкой — обновляются название, цена, описание, характеристики, категории, фото, наличие. Колонка «Статус наличия» решает витрину: instock очищает поле «в_наличии» («В наличии»), available to order пишет туда цену («Под заказ»). Цифра в колонке «Наличие» не перебивает статус, цена в этой колонке флагом не считается.</p>
                    <p><button class="button button-primary">Импортировать старый шаблон: <?php echo (int) $legacy_preview['total']; ?> позиций</button></p>
                </form>
            <?php endif; ?>
        </div>
        <?php
    }
}

Sabona_PB_Import_MVP::init();
