<?php
// Разовый импорт ремней в инфоблок 2 micoola.ru. Данные — base64 JSON, подставляет import_micoola.py.
// Товар ищется по XML_ID = код 1С, затем по артикулу внутри корневого раздела бренда (артикулы TOYOPOWER и HANSE совпадают).
use Bitrix\Main\Loader;
Loader::includeModule("iblock");
Loader::includeModule("catalog");
@set_time_limit(780);

const IB = 2;
const AVAIL_ENUM = 47464; // PROP_8 «Есть на складе»
$data = json_decode(base64_decode("__DATA__"), true);

function sectionId(array $path)
{
    static $cache = [];
    $key = implode("/", array_column($path, "code"));
    if (isset($cache[$key])) {
        return $cache[$key];
    }
    $parent = 0;
    foreach ($path as $s) {
        $f = ["IBLOCK_ID" => IB, "=CODE" => $s["code"]];
        $row = CIBlockSection::GetList([], $f, false, ["ID", "IBLOCK_SECTION_ID"])->Fetch();
        if ($row) {
            if ((int) $row["IBLOCK_SECTION_ID"] !== $parent) {
                throw new RuntimeException("раздел {$s["code"]} уже есть в другом месте");
            }
            $parent = (int) $row["ID"];
            continue;
        }
        $bs = new CIBlockSection();
        $id = $bs->Add([
            "IBLOCK_ID" => IB,
            "IBLOCK_SECTION_ID" => $parent ?: false,
            "NAME" => $s["name"],
            "CODE" => $s["code"],
            "ACTIVE" => "Y",
            "SORT" => 500,
        ]);
        if (!$id) {
            $ex = $GLOBALS["APPLICATION"]->GetException();
            throw new RuntimeException("раздел {$s["code"]}: " . ($ex ? $ex->GetString() : ""));
        }
        echo "+ раздел {$s["name"]} [{$s["code"]}] #$id\n";
        $parent = (int) $id;
    }
    return $cache[$key] = $parent;
}

// Фото только с Google Диска, только картинка, до 15 МБ.
function fetchPhoto($url)
{
    $host = parse_url($url, PHP_URL_HOST);
    if (parse_url($url, PHP_URL_SCHEME) !== "https" || !in_array($host, ["drive.usercontent.google.com", "drive.google.com"], true)) {
        return [null, "чужой адрес фото"];
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => 1,
        CURLOPT_FOLLOWLOCATION => 1,
        CURLOPT_MAXREDIRS => 3,
        CURLOPT_TIMEOUT => 90,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code !== 200 || !$body) {
        return [null, "фото HTTP $code"];
    }
    if (strlen($body) > 15 * 1024 * 1024) {
        return [null, "фото больше 15 МБ"];
    }
    $sig = bin2hex(substr($body, 0, 4));
    $ext = strpos($sig, "ffd8ff") === 0 ? "jpg" : ($sig === "89504e47" ? "png" : (substr($body, 8, 4) === "WEBP" ? "webp" : null));
    if (!$ext) {
        return [null, "фото не картинка"];
    }
    $base = tempnam(sys_get_temp_dir(), "mic");
    @unlink($base);
    $tmp = $base . "." . $ext;
    file_put_contents($tmp, $body);
    return [$tmp, null];
}

$stat = ["add" => 0, "upd" => 0, "photo" => 0, "err" => 0];
foreach ($data as $it) {
    $tmp = null;
    try {
        $secId = sectionId($it["path"]);
        $rootId = sectionId([$it["path"][0]]);
        $sel = ["ID", "DETAIL_PICTURE", "XML_ID"];
        $ex = CIBlockElement::GetList([], ["IBLOCK_ID" => IB, "=XML_ID" => $it["xml_id"]], false, false, $sel)->Fetch();
        if (!$ex && $it["art_unique"]) {
            $ex = CIBlockElement::GetList(
                [],
                ["IBLOCK_ID" => IB, "SECTION_ID" => $rootId, "INCLUDE_SUBSECTIONS" => "Y", "=PROPERTY_CML2_ARTICLE" => $it["art"]],
                false,
                false,
                $sel,
            )->Fetch();
        }

        $fields = [
            "IBLOCK_ID" => IB,
            "IBLOCK_SECTION_ID" => $secId,
            "NAME" => $it["name"],
            "CODE" => $it["code"],
            "XML_ID" => $it["xml_id"],
            "ACTIVE" => "Y",
            "DETAIL_TEXT" => $it["desc"],
            "DETAIL_TEXT_TYPE" => "text",
        ];
        if ($it["photo"] && !($ex && $ex["DETAIL_PICTURE"])) {
            [$tmp, $perr] = fetchPhoto($it["photo"]);
            if ($tmp) {
                $file = CFile::MakeFileArray($tmp);
                $file["name"] = $it["code"] . "." . pathinfo($tmp, PATHINFO_EXTENSION);
                $fields["DETAIL_PICTURE"] = $file;
                $fields["PREVIEW_PICTURE"] = $file;
            } else {
                echo "! {$it["art"]}: $perr\n";
            }
        }
        $props = ["CML2_ARTICLE" => $it["art"], "PROP_12" => $it["art_full"], "PROP_8" => AVAIL_ENUM, "CML2_BAR_CODE" => $it["barcode"]];

        $el = new CIBlockElement();
        if ($ex) {
            $id = (int) $ex["ID"];
            if (!$el->Update($id, $fields)) {
                throw new RuntimeException($el->LAST_ERROR);
            }
            CIBlockElement::SetPropertyValuesEx($id, IB, $props);
            $stat["upd"]++;
        } else {
            $id = (int) $el->Add($fields + ["PROPERTY_VALUES" => $props]);
            if (!$id) {
                throw new RuntimeException($el->LAST_ERROR);
            }
            $stat["add"]++;
        }
        if (isset($fields["DETAIL_PICTURE"])) {
            $stat["photo"]++;
        }

        $product = [
            "QUANTITY" => $it["qty"],
            "QUANTITY_TRACE" => "Y",
            "CAN_BUY_ZERO" => "D",
            "WEIGHT" => $it["weight"],
            "MEASURE" => $it["measure"],
            "TYPE" => 1,
        ];
        if (CCatalogProduct::GetByID($id)) {
            CCatalogProduct::Update($id, $product);
        } else {
            CCatalogProduct::Add(["ID" => $id] + $product);
        }
        if (!CPrice::SetBasePrice($id, $it["price"], "RUB")) {
            throw new RuntimeException("цена не записалась");
        }
    } catch (Throwable $e) {
        $stat["err"]++;
        echo "! {$it["art"]} ({$it["xml_id"]}): " . trim(strip_tags($e->getMessage())) . "\n";
    } finally {
        if ($tmp) {
            @unlink($tmp);
        }
    }
}
echo json_encode($stat), "\n";
