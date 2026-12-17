<?php
// php tests/pb-import-test.php — плагин «Импорт ПБ» (sabona-pb-import.php) на заглушках WP/WooCommerce.
// Дерево категорий — снимок с сайта 17.12.2026 (tests/fixtures/product_cat.json).
define("ABSPATH", __DIR__);

$GLOBALS["terms"] = array_map(function ($t) {
    return (object) $t;
}, json_decode(
    file_get_contents(__DIR__ . "/fixtures/product_cat.json"),
    true,
));
$GLOBALS["db"] = []; // id => ['status', 'sku', 'cats', 'name', 'meta' => []]
$GLOBALS["next_id"] = 1000;
$GLOBALS["uploads"] = sys_get_temp_dir() . "/sabona-pb-test-" . getmypid();
@mkdir($GLOBALS["uploads"] . "/wpallimport/files", 0777, true);
touch($GLOBALS["uploads"] . "/wpallimport/files/have.jpg");

function add_action() {}
function get_option($k, $d = false)
{
    return $d;
}
function update_option()
{
    return true;
}
function get_terms()
{
    return $GLOBALS["terms"];
}
function is_wp_error()
{
    return false;
}
function esc_html($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES);
}
function wp_kses_post($s)
{
    return $s;
}
function get_edit_post_link($id)
{
    return "edit:$id";
}
function trailingslashit($s)
{
    return rtrim($s, "/") . "/";
}
function wp_upload_dir()
{
    return ["basedir" => $GLOBALS["uploads"]];
}
function get_post_meta($id, $k, $single = true)
{
    return $GLOBALS["db"][$id]["meta"][$k] ?? "";
}
function update_post_meta($id, $k, $v)
{
    $GLOBALS["db"][$id]["meta"][$k] = $v;
    return true;
}
function wc_get_product_id_by_sku($sku)
{
    foreach ($GLOBALS["db"] as $id => $p) {
        if ($p["status"] !== "trash" && $sku !== "" && $p["sku"] === $sku) {
            return $id;
        }
    }
    return 0;
}
function get_posts($args)
{
    $ids = array_keys($GLOBALS["db"]);
    sort($ids);
    foreach ($ids as $id) {
        if ($GLOBALS["db"][$id]["status"] === "trash") {
            continue;
        }
        foreach ($args["meta_query"] as $k => $q) {
            if (
                $k !== "relation" &&
                (string) get_post_meta($id, $q["key"]) === $q["value"]
            ) {
                return [$id];
            }
        }
    }
    return [];
}
function wc_get_product($id)
{
    return isset($GLOBALS["db"][$id]) ? new WC_Product_Simple($id) : false;
}
class WC_Product_Simple
{
    private $id = 0;
    private $d = ["status" => "draft", "sku" => "", "cats" => [], "name" => ""];
    public function __construct($id = 0)
    {
        if ($id) {
            $this->id = $id;
            $this->d = $GLOBALS["db"][$id];
        }
    }
    public function set_name($v)
    {
        $this->d["name"] = $v;
    }
    public function set_status($v)
    {
        $this->d["status"] = $v;
    }
    public function set_sku($v)
    {
        $other = wc_get_product_id_by_sku($v);
        if ($other && $other !== $this->id) {
            throw new Exception("Invalid or duplicated SKU.");
        }
        $this->d["sku"] = $v;
    }
    public function set_category_ids($v)
    {
        $this->d["cats"] = $v;
    }
    public function save()
    {
        if (!$this->id) {
            $this->id = ++$GLOBALS["next_id"];
            $this->d["meta"] = [];
        }
        $meta = $GLOBALS["db"][$this->id]["meta"] ?? $this->d["meta"];
        $GLOBALS["db"][$this->id] = ["meta" => $meta] + $this->d;
        return $this->id;
    }
    public function __call($m, $a)
    {
        return null;
    }
}

require __DIR__ . "/../plugins/sabona-pb-import.php";
$P = "Sabona_PB_Import_MVP";
$priv = function ($name) use ($P) {
    $m = new ReflectionMethod($P, $name);
    return function (...$args) use ($m) {
        return $m->invoke(null, ...$args);
    };
};

$ok = 0;
$eq = function ($got, $want, $name) use (&$ok) {
    if ($got !== $want) {
        fwrite(
            STDERR,
            "FAIL $name\n got:  " .
                var_export($got, true) .
                "\n want: " .
                var_export($want, true) .
                "\n",
        );
        exit(1);
    }
    $ok++;
};
$db_reset = function (array $products) {
    $GLOBALS["db"] = [];
    foreach ($products as $id => $p) {
        $GLOBALS["db"][$id] = $p + [
            "status" => "publish",
            "sku" => "",
            "cats" => [],
            "name" => "",
            "meta" => [],
        ];
    }
};

// --- Блок «А» не принимает файл старого шаблона (так было 27.11) ---
$legacy_headers = [
    "№",
    "Артикул",
    "Фото",
    "Скрыть",
    "GUID*",
    "Описание",
    "Статус наличия",
    "Номенклатура*",
    "Цена",
    "Характеристики",
    "Раздел 1",
    "Раздел 2",
    "Раздел 3",
    "Раздел 4",
];
$eq($P::looks_legacy($legacy_headers), true, "legacy headers detected");
$eq(
    $P::looks_legacy([
        "Код",
        "Номенклатура",
        "Ссылка на фото",
        "Цена с НДС",
        "Категория",
    ]),
    false,
    "pb headers are not legacy",
);
// Старое поведение: категория = «Раздел 1» = «Каталог», в словаре её нет.
$m = $P::map_rows($legacy_headers, [
    [
        "1",
        "УС-1",
        "a.jpg",
        "",
        "g",
        "d",
        "instock",
        "Пакет",
        "1",
        "",
        "Каталог",
        "Упаковочные материалы",
        "Пакеты, пленка",
        "",
    ],
]);
$eq($m["rows"][0]["category"], "Каталог", "form A takes Раздел 1");
$eq($P::pb_term_id("Каталог", $P::category_map()), 0, "Каталог not in map");

// --- Блок «А»: сопоставление колонок ---
$m = $P::map_rows(
    [
        "Штрихкод",
        "Код",
        "Номенклатура",
        "Цена без НДС",
        "Цена с НДС",
        "Категория",
    ],
    [["4601", "K1", "Товар", "10", "12", "Кухня"]],
);
$eq(
    [
        $m["column_map"]["barcode"],
        $m["column_map"]["sku"],
        $m["column_map"]["price"],
    ],
    [0, 1, 4],
    "exact headers first, barcode before code",
);
$eq(
    [$m["rows"][0]["sku"], $m["rows"][0]["code"], $m["rows"][0]["price"]],
    ["4601", "K1", 12.0],
    "row values",
);
$m = $P::map_rows(
    ["Код товара", "Наименование", "Цена, руб"],
    [["K2", "Товар", "5"]],
);
$eq(
    [$m["column_map"]["sku"], $m["column_map"]["price"]],
    [0, 2],
    "substring fallback still works",
);
$eq($P::pb_term_id(" кухня ", $P::category_map()), 418, "pb map: case/space");
$eq($P::pb_term_id("", $P::category_map()), 0, "pb map: empty");
$eq($P::pb_term_id("Уборка", $P::category_map()), 413, "pb map: Уборка → настоящие «Корзины», не удалённый дубль 473");
$eq($P::pb_term_id("Уборка", ["Уборка" => 99999]), 0, "pb map: категории нет на сайте → 0 (новый товар не создаётся)");

// --- Мелочи ---
$eq(
    [
        $P::is_truthy("true"),
        $P::is_truthy(" TRUE "),
        $P::is_truthy("1"),
        $P::is_truthy(""),
        $P::is_truthy("false"),
        $P::is_truthy("0"),
    ],
    [true, true, true, false, false, false],
    "is_truthy",
);
$eq(
    [
        $P::parse_price("1 234,50"),
        $P::parse_price("1\u{00A0}234,5"),
        $P::parse_price("626.71"),
        $P::parse_price("abc"),
        $P::parse_price(""),
    ],
    [1234.5, 1234.5, 626.71, 0, 0],
    "parse_price",
);
$eq(
    [
        $P::is_real_guid("def3a884-d949-11ef"),
        $P::is_real_guid("ЦБ-1_provider"),
        $P::is_real_guid(""),
    ],
    [true, false, false],
    "is_real_guid",
);

// --- Разделы → категории на реальном дереве сайта ---
$cat = function (array $path) use ($P) {
    $r = $P::resolve_category_info($path);
    return [$r["id"], $r["missing"]];
};
$eq(
    $cat(["Одноразовая посуда", "ЭКО посуда"]),
    [455, []],
    "eco: real 455, not root dup 506",
);
$eq(
    $cat(["Упаковочные материалы", "Блистерная упаковка"]),
    [416, []],
    "blister: 416, not root dup 475",
);
$eq(
    $cat(["Изделия из твёрдого пластика", "Хранение", "Корзины"]),
    [413, []],
    "plastic alias: хранение → 412 → корзины 413",
);
$eq(
    $cat(["Изделия из твердого пластика", "Пластиковые изделия для хранения"]),
    [412, []],
    "е/ё",
);
$eq(
    $cat(["Изделия из твёрдого пластика", "Хранение", "Коробки и ящики"]),
    [417, []],
    "коробки alias",
);
$eq(
    $cat(["Изделия из твёрдого пластика", "Для кухни", "Контейнеры для свч"]),
    [419, []],
    "kitchen alias",
);
$eq(
    $cat(["Товары для дома", "Фольга, пленка, пергамент"]),
    [441, []],
    "foil under renamed root",
);
$eq($cat(["Товары для дома", "гигиена"]), [465, []], "case");
$eq(
    $cat(["Товары для дома", "Мешки для мусора"]),
    [442, []],
    "мешки alias, not root dup 501",
);
$eq(
    $cat(["Товары для дома", "Пакеты для льда, заморозки и гриля"]),
    [436, ["Пакеты для льда, заморозки и гриля"]],
    "missing child stays in parent, not root dup 498",
);
$eq($cat(["Одноразовая посуда", "Наборы"]), [446, []], "наборы alias");
$eq($cat(["Изделия из твёрдого пластика"]), [411, []], "root only");
$eq($cat(["Неизвестный раздел"]), [0, ["Неизвестный раздел"]], "unknown root");
$eq(
    $cat(["Неизвестный раздел", "Корзины"]),
    [0, ["Неизвестный раздел", "Корзины"]],
    "ambiguous name not guessed",
);
$eq($cat([]), [0, []], "empty path");
$eq(
    $P::resolve_category_path(["Одноразовая посуда", "ЭКО посуда"]),
    455,
    "wrapper",
);

// --- Старый шаблон: строки ---
$map = $P::map_legacy_rows($legacy_headers, [
    [
        "1",
        "",
        "f.jpg",
        "true",
        "guid-no-sku",
        "",
        "available to order",
        "Без артикула",
        "10",
        "",
        "Каталог",
        "Одноразовая посуда",
        "ЭКО посуда",
        "",
    ],
]);
$row = $map["rows"][0];
$eq(
    [
        $row["sku"],
        $row["guid"],
        $row["hide"],
        $row["hide_col"],
        $row["category_path"],
    ],
    ["", "guid-no-sku", "true", true, ["Одноразовая посуда", "ЭКО посуда"]],
    "row without sku keeps guid",
);
$map = $P::map_legacy_rows(["GUID", "Номенклатура"], [["g1", "Товар"]]);
$eq(
    $map["column_map"],
    ["name" => 1, "guid" => 0],
    "guid without артикул accepted",
);
try {
    $P::map_legacy_rows(["Код", "Номенклатура"], [["1", "x"]]);
    $eq("no exception", "exception", "pb file in form B");
} catch (Exception $e) {
    $ok++;
}

// --- Поиск существующего товара ---
$find = $priv("find_existing");
$conflict = $priv("guid_conflict");
$db_reset([
    10 => ["sku" => "b16b7cf51193", "meta" => ["guid" => "G-WPAI"]], // WP All Import: SKU случайный
    20 => ["sku" => "S", "meta" => ["guid" => "G-20"]],
    30 => ["sku" => "D1", "meta" => ["guid" => "G-DUP"]],
    31 => ["sku" => "D2", "meta" => ["guid" => "G-DUP"]],
    40 => [
        "sku" => "УС-1",
        "meta" => [
            "_sabona_pb_guid" => "УС-1_provider",
            "_sabona_pb_import" => "1",
        ],
    ],
    50 => ["status" => "trash", "sku" => "T", "meta" => ["guid" => "G-T"]],
]);
$eq($find("УС-9", "G-WPAI", ""), 10, "by WPAI guid despite other sku");
$eq($find("S", "G-20", ""), 20, "by guid");
$eq($find("S", "G-OTHER", ""), 20, "by sku fallback");
$eq($conflict(20, "G-OTHER"), true, "same sku, other real guid → conflict");
$eq($conflict(20, "S_provider"), false, "stub guid never conflicts");
$eq($conflict(20, "G-20"), false, "same guid");
$eq($conflict(40, "G-NEW"), false, "product without real guid");
$eq($find("", "G-DUP", ""), 30, "dup guid → oldest");
$eq($find("", "G-T", ""), 0, "trash ignored");
$eq($find("X", "", "УС-1"), 0, "code lookup uses _sabona_pb_code only");

// --- Импорт старого шаблона целиком ---
$rows = $P::map_legacy_rows($legacy_headers, [
    // 1. новый, раздел найден
    [
        "1",
        "A1",
        "have.jpg",
        "",
        "G-A1",
        "Описание",
        "instock",
        "Тарелка эко",
        "5",
        "<p><strong>Цвет:</strong>белый</p>",
        "Каталог",
        "Одноразовая посуда",
        "ЭКО посуда",
        "",
    ],
    // 2. новый, раздел не найден → не создаём (раньше — «Горшки для цветов»)
    [
        "2",
        "A2",
        "",
        "",
        "G-A2",
        "",
        "instock",
        "Непонятный",
        "5",
        "",
        "Каталог",
        "Неизвестный раздел",
        "",
        "",
    ],
    // 3. новый, «Скрыть» = true → черновик даже при «Опубликовать»
    [
        "3",
        "A3",
        "nope.jpg",
        "true",
        "G-A3",
        "",
        "available to order",
        "Скрытый",
        "7",
        "",
        "Каталог",
        "Упаковочные материалы",
        "Блистерная упаковка",
        "",
    ],
    // 4. без артикула, по GUID находим товар WP All Import (обновление)
    [
        "4",
        "",
        "",
        "",
        "G-WPAI",
        "",
        "instock",
        "Обновлённый",
        "9",
        "",
        "Каталог",
        "Товары для дома",
        "Мешки для мусора",
        "",
    ],
    // 5. артикул совпал с товаром 20, но GUID другой — не трогаем
    [
        "5",
        "S",
        "",
        "",
        "G-OTHER",
        "",
        "instock",
        "Чужой",
        "1",
        "",
        "Каталог",
        "Одноразовая посуда",
        "",
        "",
    ],
    // 6. найден по GUID, но его артикул уже у товара 40 → пропуск с ID
    [
        "6",
        "УС-1",
        "",
        "",
        "G-20",
        "",
        "instock",
        "Конфликт",
        "1",
        "",
        "Каталог",
        "Одноразовая посуда",
        "",
        "",
    ],
    // 7. существующий, раздел не найден → категории не трогаем, предупреждение
    [
        "7",
        "D1",
        "",
        "",
        "G-DUP",
        "",
        "instock",
        "Дубль",
        "1",
        "",
        "Каталог",
        "Неизвестный раздел",
        "",
        "",
    ],
])["rows"];
$db_reset([
    10 => [
        "sku" => "b16b7cf51193",
        "cats" => [501],
        "meta" => ["guid" => "G-WPAI"],
    ],
    20 => ["sku" => "S", "name" => "Свой", "meta" => ["guid" => "G-20"]],
    30 => ["sku" => "D1", "cats" => [409], "meta" => ["guid" => "G-DUP"]],
    40 => [
        "sku" => "УС-1",
        "meta" => [
            "_sabona_pb_guid" => "УС-1_provider",
            "_sabona_pb_import" => "1",
        ],
    ],
]);
$res = $P::import_legacy($rows, "publish", true);
$created = array_column($res["created"], "sku");
$updated = array_column($res["updated"], "sku");
$skipped = array_column($res["skipped"], "reason", "sku");
$warn = array_column($res["warnings"], "reason", "sku");
$eq($created, ["A1", "A3"], "created");
$eq($updated, ["G-WPAI", "D1"], "updated");
$eq(array_keys($skipped), ["A2", "S", "УС-1"], "skipped rows");
$eq(
    $skipped["A2"],
    "раздел не найден на сайте — товар не создан",
    "skip reason: no category",
);
$eq(
    array_column($res["skipped"], "detail", "sku")["УС-1"],
    "ID 40",
    "sku conflict names the other product",
);
$byname = [];
foreach ($GLOBALS["db"] as $id => $p) {
    $byname[$p["name"]] = $id;
}
$a1 = $GLOBALS["db"][$byname["Тарелка эко"]];
$eq(
    [$a1["status"], $a1["cats"], $a1["meta"]["guid"], $a1["meta"]["skryt"]],
    ["publish", [455], "G-A1", ""],
    "A1 published in ЭКО посуда, guid saved",
);
$a3 = $GLOBALS["db"][$byname["Скрытый"]];
$eq(
    [$a3["status"], $a3["cats"], $a3["meta"]["skryt"]],
    ["draft", [416], "true"],
    "hidden → draft",
);
$eq(
    $GLOBALS["db"][10]["cats"],
    [442],
    "WPAI product moved from root dup to real category",
);
$eq(
    [$GLOBALS["db"][10]["sku"], $GLOBALS["db"][10]["name"]],
    ["b16b7cf51193", "Обновлённый"],
    "sku untouched when file has none",
);
$eq(
    $GLOBALS["db"][20]["name"],
    "Свой",
    "other product with same sku untouched",
);
$eq(
    $GLOBALS["db"][30]["cats"],
    [409],
    "existing: unresolved category left as is",
);
$eq(
    $warn["D1"] ?? "",
    "раздел не найден — категории товара не меняли",
    "warning for unresolved existing",
);
$eq(
    isset($warn["A3"]) && strpos($warn["A3"], "нет файла фото") !== false,
    true,
    "missing photo file warned",
);
$eq(isset($warn["A1"]), false, "present photo file not warned");
$eq(count($GLOBALS["db"]), 6, "no stray products");

// Повторный прогон того же файла не плодит дубли.
$res2 = $P::import_legacy($rows, "publish", true);
$eq(
    [count($res2["created"]), count($GLOBALS["db"])],
    [0, 6],
    "rerun: nothing new",
);

// --- Артикул с нулями (так на сайте с апреля) не обрезается ---
$clean = $priv("clean_num_str");
$eq(
    [
        $clean("00000002194"),
        $clean("0055"),
        $clean("2194.0"),
        $clean("4.627088100543E+12"),
        $clean("ЦБ-0001"),
    ],
    ["00000002194", "0055", "2194", "4627088100543", "ЦБ-0001"],
    "clean_num_str keeps leading zeros",
);
$db_reset([
    // апрельский оригинал: SKU с нулями, ACF guid — заглушка
    29773 => [
        "sku" => "00000002194",
        "cats" => [455],
        "name" => "Оригинал",
        "meta" => ["guid" => "00000002194_provider"],
    ],
    // дубль от 27.11: нули обрезаны
    31424 => [
        "sku" => "2194",
        "cats" => [409],
        "name" => "Дубль 2194",
        "meta" => [
            "_sabona_pb_import" => "1",
            "_sabona_pb_guid" => "2194_provider",
        ],
    ],
]);
$zero = $P::map_legacy_rows($legacy_headers, [
    [
        "1",
        "00000002194",
        "",
        "",
        "11111111-2222-3333-4444-555555555555",
        "",
        "instock",
        "Оригинал из файла",
        "5",
        "",
        "Каталог",
        "Одноразовая посуда",
        "ЭКО посуда",
        "",
    ],
])["rows"];
$eq($zero[0]["sku"], "00000002194", "legacy row keeps zeros");
$rz = $P::import_legacy($zero, "publish", true);
$eq(
    [
        array_column($rz["updated"], "id"),
        count($rz["created"]),
        $GLOBALS["db"][29773]["sku"],
        $GLOBALS["db"][29773]["name"],
        $GLOBALS["db"][31424]["name"],
        count($GLOBALS["db"]),
    ],
    [[29773], 0, "00000002194", "Оригинал из файла", "Дубль 2194", 2],
    "zero sku updates original, not the 27.11 duplicate",
);
$eq(
    $P::map_rows(["Артикул", "Номенклатура"], [["0055", "x"]])["rows"][0][
        "sku"
    ],
    "0055",
    "form A keeps zeros too",
);

// --- Блок «А»: позиция без категории из словаря не создаётся ---
$db_reset([]);
$pb = $P::map_rows(
    ["Код", "Номенклатура", "Цена", "Категория"],
    [["K1", "Ведро", "10", "Кухня"], ["K2", "Лопата", "10", "Каталог"]],
)["rows"];
$r = $P::import($pb, "draft");
$eq(
    [count($r["created"]), $r["skipped"][0]["reason"] ?? ""],
    [1, "категории нет в словаре — товар не создан"],
    "form A skips unmapped category",
);
$eq(
    array_values(array_column($GLOBALS["db"], "cats")),
    [[418]],
    "form A created product has category",
);

echo "ok $ok\n";
