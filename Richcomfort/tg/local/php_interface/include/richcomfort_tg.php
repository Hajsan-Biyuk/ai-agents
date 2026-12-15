<?php
/**
 * Заявки richcomfort.ru → Telegram (группа «Рич комфорт заявки»).
 * Формы Аспро allcorp3 — инфоблоки aspro_allcorp3_form (USE_BITRIX_FORM=N), событие OnAfterFormSend.
 * Источник — только шифром «Номер заявки: ДДЧЧММ-XY» (правило tg-zayavki-istochnik.md).
 * Токен и чат — b_option, модуль richcomfort.tg: tg_token, tg_chat. Подключается из init.php.
 */

require_once __DIR__ . "/tz_source.php";

class RichcomfortTg
{
    // Служебные поля форм, менеджеру не нужны.
    const SKIP = ["SESSION_ID", "STAFF_EMAIL_HIDDEN", "USER"];

    /** aspro.allcorp3 OnAfterFormSend: результат формы уже сохранён в инфоблок. */
    public static function onFormSend(&$arFields)
    {
        try {
            $iblockId = (int) $arFields["IBLOCK_ID"];
            $ib = \CIBlock::GetByID($iblockId)->Fetch();
            $lines = [
                "<b>Новая заявка: " .
                self::e($ib ? $ib["NAME"] : "Форма с сайта") .
                "</b>",
            ];
            $values = isset($arFields["PROPERTY_VALUES"])
                ? (array) $arFields["PROPERTY_VALUES"]
                : [];
            $props = \CIBlockProperty::GetList(
                ["SORT" => "ASC", "ID" => "ASC"],
                [
                    "IBLOCK_ID" => $iblockId,
                ],
            );
            while ($p = $props->Fetch()) {
                if (
                    !isset($values[$p["CODE"]]) ||
                    in_array($p["CODE"], self::SKIP, true)
                ) {
                    continue;
                }
                $v = self::value($p, $values[$p["CODE"]]);
                if ($v !== "") {
                    $lines[] =
                        "<b>" . self::e($p["NAME"]) . ":</b> " . self::e($v);
                }
            }
            self::send(array_merge($lines, self::tail()));
        } catch (\Throwable $e) {
            // Заявка уже сохранена и ушла письмом — Telegram не должен ломать форму.
            AddMessage2Log(
                "richcomfort.tg form: " . $e->getMessage(),
                "richcomfort.tg",
            );
        }
    }

    /** OnProlog: скрипт источника трафика (cookie tz_src) на всех страницах сайта. */
    public static function addSourceJs()
    {
        if (!defined("ADMIN_SECTION")) {
            \Bitrix\Main\Page\Asset::getInstance()->addString(
                '<script src="/local/js/source.js?v=1"></script>',
                true,
            );
        }
    }

    /** Значение поля формы текстом: файлы — количеством, список — подписью. */
    private static function value(array $p, $v)
    {
        if ($p["PROPERTY_TYPE"] === "F") {
            $files = is_array($v) && isset($v["name"]) ? [$v] : (array) $v;
            $n = count(
                array_filter(
                    $files,
                    fn($f) => is_array($f) && !empty($f["name"]),
                ),
            );
            return $n ? $n . " шт. — в письме и в админке" : "";
        }
        $out = [];
        foreach ((array) $v as $x) {
            $x = is_array($x) ? (string) ($x["VALUE"] ?? "") : (string) $x;
            if ($p["PROPERTY_TYPE"] === "L" && ctype_digit($x)) {
                $enum = \CIBlockPropertyEnum::GetByID((int) $x);
                $x = $enum ? $enum["VALUE"] : $x;
            }
            $out[] = $x;
        }
        return self::clean(implode(", ", $out), 1500);
    }

    /** Страница (с которой отправили, без ?query) и шифр источника. */
    private static function tail()
    {
        $lines = [];
        $ref = isset($_SERVER["HTTP_REFERER"])
            ? (string) $_SERVER["HTTP_REFERER"]
            : "";
        if (
            $ref !== "" &&
            preg_replace(
                "/^www\./",
                "",
                (string) parse_url($ref, PHP_URL_HOST),
            ) === preg_replace("/^www\./", "", (string) $_SERVER["HTTP_HOST"])
        ) {
            $lines[] =
                "<b>Страница:</b> " . self::e(TZ_Messages::page_url($ref));
        }
        return array_merge($lines, TZ_Source::lines());
    }

    private static function send(array $lines)
    {
        $token = \Bitrix\Main\Config\Option::get(
            "richcomfort.tg",
            "tg_token",
            "",
        );
        $chat = \Bitrix\Main\Config\Option::get(
            "richcomfort.tg",
            "tg_chat",
            "",
        );
        if ($token === "" || $chat === "") {
            return false;
        }
        $http = new \Bitrix\Main\Web\HttpClient([
            "socketTimeout" => 5,
            "streamTimeout" => 5,
        ]);
        $res = json_decode(
            (string) $http->post(
                "https://api.telegram.org/bot" . $token . "/sendMessage",
                [
                    "chat_id" => $chat,
                    "text" => mb_substr(implode("\n", $lines), 0, 4000),
                    "parse_mode" => "HTML",
                    "disable_web_page_preview" => "true",
                ],
            ),
            true,
        );
        if (empty($res["ok"])) {
            AddMessage2Log(
                "Telegram: " .
                    (isset($res["description"])
                        ? $res["description"]
                        : $http->getStatus()),
                "richcomfort.tg",
            );
            return false;
        }
        return true;
    }

    private static function clean($v, $len)
    {
        return mb_substr(
            trim(preg_replace("/\s+/u", " ", strip_tags((string) $v))),
            0,
            $len,
        );
    }

    private static function e($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, "UTF-8");
    }
}
