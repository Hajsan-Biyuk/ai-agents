<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}

// Редизайн richcomfort.ru по Figma (исходник: Cursor-sheer/Richcomfort/redesign).
// Для всех включается только по команде: RC_DEFAULT_ON = true. Откат — false.
if (!defined("RC_DEFAULT_ON")) {
    define("RC_DEFAULT_ON", false);
}

// ?rc_preview=1 — новая версия себе (cookie 30 дней), ?rc_preview=0 — старая.
if (!function_exists("rc_on")) {
    function rc_on()
    {
        static $on = null;
        if ($on !== null) {
            return $on;
        }
        $q = $_GET["rc_preview"] ?? null;
        if ($q === "1" || $q === "0") {
            $on = $q === "1";
            if (!headers_sent()) {
                setcookie("rc_preview", $q, time() + 30 * 86400, "/");
            }
        } elseif (
            isset($_COOKIE["rc_preview"]) &&
            in_array($_COOKIE["rc_preview"], ["0", "1"], true)
        ) {
            $on = $_COOKIE["rc_preview"] === "1";
        } else {
            $on = RC_DEFAULT_ON;
        }
        // Композит хранит общий вид страниц: личный предпросмотр не кладём в кеш и не берём из него.
        if ($on !== RC_DEFAULT_ON) {
            if (class_exists("\\Bitrix\\Main\\Composite\\Page")) {
                \Bitrix\Main\Composite\Page::getInstance()->markNonCacheable();
            }
            $ncc =
                \Bitrix\Main\Config\Option::get(
                    "main",
                    "cookie_name",
                    "BITRIX_SM",
                ) . "_NCC";
            if (!headers_sent() && ($_COOKIE[$ncc] ?? "") !== "Y") {
                setcookie($ncc, "Y", 0, "/");
            }
        }
        return $on;
    }
}
