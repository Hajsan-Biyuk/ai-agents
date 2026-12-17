<?php
/**
 * Plugin Name: Sabona — поиск без учёта дефисов и пробелов
 * Description: Ajax Search Lite: «РК35», «РК 35», «рк-35» находят «РК-35(М)» — название и запрос сравниваются без пробелов, дефисов и скобок. Метаполя — только артикул, SKU, описание и штрихкод вместо всех (поиск был ~8 с).
 * Version: 1.2.0
 * Author: Sheer
 */

defined("ABSPATH") || exit();

/**
 * Символы, которые не учитываются при сравнении названия с запросом.
 */
function sabona_search_strip_chars()
{
    return [" ", "-", "–", "(", ")"];
}

/**
 * В SQL Ajax Search Lite заменяет условия «post_title LIKE '…'» на сравнение
 * без пробелов, дефисов и скобок — с обеих сторон.
 * Если формат SQL после обновления плагина изменится, условия просто не найдутся
 * и поиск работает как раньше.
 *
 * @param string $sql   SQL-запрос поиска.
 * @param string $posts  Имя таблицы записей ($wpdb->posts).
 * @param string $phrase Запрос пользователя (сырой ввод, экранируется здесь).
 * @return string
 */
function sabona_search_normalize_sql($sql, $posts, $phrase = "")
{
    $strip = sabona_search_strip_chars();
    $expr = $posts . ".post_title";
    foreach ($strip as $ch) {
        $expr = "REPLACE($expr,'$ch','')";
    }

    $col = preg_quote($posts . ".post_title", "/");
    // LIKE [_utf8|N]'значение' — значение уже экранировано плагином (\' и \\).
    $re = "/(?<![\\w.])$col LIKE ([A-Za-z0-9_]*)'((?:[^'\\\\]|\\\\.)*)'/u";

    $out = preg_replace_callback(
        $re,
        function ($m) use ($expr, $strip) {
            $value = str_replace($strip, "", $m[2]);
            // Пустой шаблон ('%%') совпал бы со всем каталогом — оставляем как было.
            if (trim($value, "%") === "") {
                return $m[0];
            }
            return $expr . " LIKE " . $m[1] . "'" . $value . "'";
        },
        $sql,
    );

    if (!is_string($out)) {
        return $sql;
    }

    // Бонус к релевантности, если название содержит весь запрос целиком:
    // иначе «РК 35» отдаёт первые места товарам с «рк» внутри слов («гоРКа»).
    $norm = str_replace($strip, "", (string) $phrase);
    if (mb_strlen($norm) >= 2) {
        $like = esc_sql(addcslashes($norm, "\\_%"));
        $out = str_replace(
            " as `relevance`",
            " + (CASE WHEN $expr LIKE '%$like%' THEN 1000 ELSE 0 END) as `relevance`",
            $out,
        );
    }

    return $out;
}

/**
 * Метаполя, в которых ищет Ajax Search Lite. С «искать во всех полях» он проверял
 * цены, остатки, имена файлов фото и служебные поля WooCommerce, и один запрос
 * шёл ~8 с: коррелированный EXISTS по всему postmeta.
 */
function sabona_search_meta_keys()
{
    return ["артикул", "_sku", "описание", "_global_unique_id"];
}

/**
 * EXISTS (SELECT 1 FROM postmeta WHERE (( meta_value LIKE '…' )) AND posts.ID = postmeta.post_id)
 * → posts.ID IN (SELECT post_id FROM postmeta WHERE meta_key IN (…) AND (( meta_value LIKE '…' ))).
 * Условие по строке то же, поиск только по нужным полям. Не узнали формат — SQL без изменений.
 */
function sabona_search_meta_sql($sql, $posts, $postmeta)
{
    $pm = preg_quote($postmeta, "/");
    $p = preg_quote($posts, "/");
    $like = "$pm\\.meta_value LIKE [A-Za-z0-9_]*'(?:[^'\\\\]|\\\\.)*'";
    $re = "/EXISTS \\(SELECT 1 FROM $pm WHERE ((?:[\\s()]|OR|AND|$like)+?) AND $p\\.ID = $pm\\.post_id\\)/u";
    $keys = "'" . implode("','", sabona_search_meta_keys()) . "'";
    $out = preg_replace_callback(
        $re,
        function ($m) use ($posts, $postmeta, $keys) {
            return "$posts.ID IN (SELECT post_id FROM $postmeta WHERE meta_key IN ($keys) AND " .
                trim($m[1]) .
                ")";
        },
        $sql,
    );
    return is_string($out) ? $out : $sql;
}

add_filter(
    "asl_query_cpt",
    function ($sql, $args = null) {
        global $wpdb;
        $phrase = isset($args["s"]) ? $args["s"] : "";
        $sql = sabona_search_meta_sql($sql, $wpdb->posts, $wpdb->postmeta);
        return sabona_search_normalize_sql($sql, $wpdb->posts, $phrase);
    },
    10,
    2,
);
