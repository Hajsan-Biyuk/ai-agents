<?php
/**
 * Plugin Name: Sabona — поиск без учёта дефисов и пробелов
 * Description: Ajax Search Lite: «РК35», «РК 35», «рк-35» находят «РК-35(М)». Название товара и запрос сравниваются без пробелов, дефисов и скобок.
 * Version: 1.1.0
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

add_filter(
    "asl_query_cpt",
    function ($sql, $args = null) {
        global $wpdb;
        $phrase = isset($args["s"]) ? $args["s"] : "";
        return sabona_search_normalize_sql($sql, $wpdb->posts, $phrase);
    },
    10,
    2,
);
