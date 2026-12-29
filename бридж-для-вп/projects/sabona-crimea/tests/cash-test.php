<?php
/** php tests/cash-test.php [scan-db.json] — замены из tools/sabona-cash.php (без WordPress). */

define("ABSPATH", "/");
function add_action() {}
class WP_Error
{
    public function __construct(public $code = "", public $msg = "") {}
}
require __DIR__ . "/../tools/sabona-cash.php";

function check($ok, $name)
{
    if (!$ok) {
        fwrite(STDERR, "FAIL: $name\n");
        exit(1);
    }
}

$C = "Sabona_Cash";
check($C::replace("а б", md5("а б"), [["а", "в"]]) === "в б", "обычная замена");
check(
    $C::replace("а а", md5("а а"), [["а", "в"]]) instanceof WP_Error,
    "две одинаковые фразы — отказ",
);
check(
    $C::replace("а б", md5("другое"), [["а", "в"]]) instanceof WP_Error,
    "текст менялся — отказ",
);

$row = fn($t, $c) => ["k_text" => $t, "k_col" => $c];
$pays = $C::pays([
    $row("Наличный\r\nрасчет", "left"),
    $row("Безналичный расчет с НДС и без НДС", "left"),
    $row("Оплата по QR-коду через СБП", "right"),
    $row("Безналичный перевод по реквизитам", "full"),
]);
check(count($pays) === 3, "убрана только строка «Наличный»");
check($pays[2]["k_col"] === "left", "перевод по реквизитам — в левую колонку");

if (isset($argv[1])) {
    $db = json_decode(file_get_contents($argv[1]), true);
    $old = ["term|415|description" => $db["terms"][0]["v"]];
    foreach ($db["postmeta"] as $m) {
        $old["meta|{$m["post_id"]}|{$m["meta_key"]}"] = $m["v"];
    }
    foreach ($C::plan() as $key => [$md5, $pairs]) {
        $new = $C::replace($old[$key], $md5, $pairs);
        check(is_string($new), "$key: " . ($new->msg ?? ""));
        check(
            !preg_match("/(?<!без)наличн|5\s?%/iu", $new),
            "$key: остались наличные",
        );
        if (str_ends_with($key, "sb_biz")) {
            check(is_array(json_decode($new, true)), "$key: JSON");
        }
    }
    echo $C::replace(
    $old["meta|2|партнеры_описание"],
    ...$C::plan()["meta|2|партнеры_описание"],
),
        "\n";
}
echo "ok\n";
