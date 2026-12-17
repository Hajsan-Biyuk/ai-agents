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

// Метаполя: EXISTS по всему postmeta → список ID из отдельного запроса (фрагмент SQL ASL 4.14.5 на бою, 17.12).
$asked = [];
$find = function ($cond) use (&$asked) {
    $asked[] = $cond;
    if (strpos($cond, "ошибка") !== false) {
        return null; // ошибка БД
    }
    if (strpos($cond, "пусто") !== false) {
        return [];
    }
    return ["24703", 22012, "22012", 0];
};
$m = function ($sql) use ($find) {
    return sabona_search_meta_sql($sql, "wp_posts", "wp_postmeta", $find);
};
$eq(
    $m(
        "OR ( wp_terms.name LIKE '%тарелка%' ) OR ( EXISTS (SELECT 1 FROM wp_postmeta WHERE (( wp_postmeta.meta_value LIKE '%тарелка%' )) AND wp_posts.ID = wp_postmeta.post_id) )) )",
    ),
    "OR ( wp_terms.name LIKE '%тарелка%' ) OR ( wp_posts.ID IN (24703,22012) )) )",
    "meta exists → id list",
);
$eq(
    end($asked),
    "(( wp_postmeta.meta_value LIKE '%тарелка%' ))",
    "condition passed as is",
);
// Несколько слов в одном EXISTS и два EXISTS подряд — по запросу на каждый.
$asked = [];
$eq(
    $m(
        "EXISTS (SELECT 1 FROM wp_postmeta WHERE (( wp_postmeta.meta_value LIKE '%крышка%' ) OR ( wp_postmeta.meta_value LIKE '%500%' )) AND wp_posts.ID = wp_postmeta.post_id) AND EXISTS (SELECT 1 FROM wp_postmeta WHERE (( wp_postmeta.meta_value LIKE '%пусто%' )) AND wp_posts.ID = wp_postmeta.post_id)",
    ),
    "wp_posts.ID IN (24703,22012) AND 0",
    "multi words + empty",
);
$eq(count($asked), 2, "one lookup per exists");
// Ошибка БД — условие остаётся прежним.
$sql =
    "EXISTS (SELECT 1 FROM wp_postmeta WHERE (( wp_postmeta.meta_value LIKE '%ошибка%' )) AND wp_posts.ID = wp_postmeta.post_id)";
$eq($m($sql), $sql, "db error keeps exists");
// Кавычка и «AND wp_posts.ID» внутри значения не ломают разбор.
$asked = [];
$m(
    "EXISTS (SELECT 1 FROM wp_postmeta WHERE (( wp_postmeta.meta_value LIKE '%д\\'Арт AND wp_posts.ID = x%' )) AND wp_posts.ID = wp_postmeta.post_id)",
);
$eq(
    end($asked),
    "(( wp_postmeta.meta_value LIKE '%д\\'Арт AND wp_posts.ID = x%' ))",
    "meta escaped quote",
);
// Уже ограничено полями или чужой формат — не трогаем и в БД не ходим.
$asked = [];
$sql =
    "EXISTS (SELECT 1 FROM wp_postmeta WHERE wp_postmeta.meta_key = 'x' AND (( wp_postmeta.meta_value LIKE '%a%' )) AND wp_posts.ID = wp_postmeta.post_id)";
$eq($m($sql), $sql, "meta_key filter untouched");
$sql =
    "NOT EXISTS ( SELECT * FROM wp_term_relationships as xt WHERE xt.object_id = wp_posts.ID )";
$eq($m($sql), $sql, "other exists untouched");
$eq(count($asked), 0, "no lookups for foreign sql");

echo "OK $ok\n";
