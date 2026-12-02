<?php
// php tests/search-normalize-test.php — фрагменты SQL как в Ajax Search Lite 4.14.5 (SearchPostTypes::doSearch).
define("ABSPATH", __DIR__);
function add_filter() {}
function esc_sql($s)
{
    return addslashes($s);
}
require __DIR__ . "/../mu-plugins/sabona-search-normalize.php";

$n = function ($sql) {
    return sabona_search_normalize_sql($sql, "wp_posts");
};
$title =
    "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(wp_posts.post_title,' ',''),'-',''),'–',''),'(',''),')','')";
$ok = 0;
$eq = function ($got, $want, $name) use (&$ok) {
    if ($got !== $want) {
        fwrite(STDERR, "FAIL $name\n got:  $got\n want: $want\n");
        exit(1);
    }
    $ok++;
};

// Условие по названию: запрос «РК 35» и «рк-35(м)» → без пробелов/дефисов/скобок.
$eq(
    $n("( wp_posts.post_title LIKE '%РК 35%' )"),
    "( $title LIKE '%РК35%' )",
    "space",
);
$eq(
    $n("( wp_posts.post_title LIKE '%рк-35(м)%' )"),
    "( $title LIKE '%рк35м%' )",
    "hyphen+parens",
);
$eq(
    $n("( wp_posts.post_title LIKE '%РК35%' )"),
    "( $title LIKE '%РК35%' )",
    "no sep",
);
// Релевантность тоже по названию.
$eq(
    $n("(case when\n(wp_posts.post_title LIKE 'РК 35%')\n then 20 else 0 end)"),
    "(case when\n($title LIKE 'РК35%')\n then 20 else 0 end)",
    "relevance",
);
// Содержимое, мета и термины не трогаем.
$sql =
    "( wp_posts.post_content LIKE '%РК 35%' ) OR ( wp_postmeta.meta_value LIKE '%РК 35%' )";
$eq($n($sql), $sql, "content untouched");
// Экранированная кавычка внутри значения.
$eq(
    $n("( wp_posts.post_title LIKE '%д\\'Арт 5%' )"),
    "( $title LIKE '%д\\'Арт5%' )",
    "escaped quote",
);
// Пустой после очистки шаблон не должен превращаться в «всё».
$eq(
    $n("( wp_posts.post_title LIKE '%- -%' )"),
    "( wp_posts.post_title LIKE '%- -%' )",
    "empty guard",
);
// Префикс _utf8 сохраняется; lower(...) не наш формат — без изменений.
$eq(
    $n("( wp_posts.post_title LIKE _utf8'%РК 35%' )"),
    "( $title LIKE _utf8'%РК35%' )",
    "_utf8",
);
$sql = "( lower(wp_posts.post_title) LIKE '%рк 35%' )";
$eq($n($sql), $sql, "lower() untouched");
// Чужая таблица с похожим именем не совпадает.
$sql = "( par.wp_posts.post_title LIKE '%РК 35%' )";
$eq($n($sql), $sql, "other alias");

// Бонус релевантности за весь запрос в названии; без фразы — нет бонуса.
$rel =
    "SELECT ((case when 1 then 10 else 0 end)) as `relevance`, 1 as `customfp`";
$eq(
    sabona_search_normalize_sql($rel, "wp_posts", "РК 35"),
    "SELECT ((case when 1 then 10 else 0 end)) + (CASE WHEN $title LIKE '%РК35%' THEN 1000 ELSE 0 END) as `relevance`, 1 as `customfp`",
    "boost",
);
$eq(sabona_search_normalize_sql($rel, "wp_posts", ""), $rel, "no phrase");
$eq(
    sabona_search_normalize_sql($rel, "wp_posts", " - "),
    $rel,
    "phrase empty after strip",
);
// Ввод пользователя: кавычка и спецсимволы LIKE экранируются.
$eq(
    sabona_search_normalize_sql($rel, "wp_posts", "a'b%_c"),
    "SELECT ((case when 1 then 10 else 0 end)) + (CASE WHEN $title LIKE '%a\\'b\\\\%\\\\_c%' THEN 1000 ELSE 0 END) as `relevance`, 1 as `customfp`",
    "escape",
);

echo "OK $ok\n";
