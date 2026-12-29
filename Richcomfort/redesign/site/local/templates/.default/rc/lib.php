<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}

// Общие функции редизайна: контакты из настроек Аспро, иконки, карточка товара.
const RC_DIR = "/local/templates/.default/rc";
const RC_CATALOG_IB = 187;
const RC_SALES_IB = 183;

// CSS и JS редизайна в <head>; версия — время изменения файла (сброс кеша браузера при заливке).
function rc_assets()
{
    $asset = \Bitrix\Main\Page\Asset::getInstance();
    $v = function ($f) {
        return (int) @filemtime($_SERVER["DOCUMENT_ROOT"] . RC_DIR . $f);
    };
    $asset->addString('<link href="' . RC_DIR . "/css/rc.css?v=" . $v("/css/rc.css") . '" rel="stylesheet">');
    $asset->addString('<script src="' . RC_DIR . "/js/rc.js?v=" . $v("/js/rc.js") . '" defer></script>');
}

// Детальная активной акции: шапка поверх баннера, без заголовка страницы Аспро.
function rc_is_sale_detail()
{
    static $r = null;
    if ($r !== null) {
        return $r;
    }
    $r = false;
    global $APPLICATION;
    if (
        preg_match("#^/sales/([^/]+)/$#", $APPLICATION->GetCurPage(false), $m) &&
        \Bitrix\Main\Loader::includeModule("iblock")
    ) {
        $r = (bool) CIBlockElement::GetList(
            [],
            ["IBLOCK_ID" => RC_SALES_IB, "=CODE" => $m[1], "ACTIVE" => "Y", "ACTIVE_DATE" => "Y"],
            false,
            ["nTopCount" => 1],
            ["ID"],
        )->Fetch();
    }
    return $r;
}

function rc_body_class()
{
    global $APPLICATION;
    if ($APPLICATION->GetCurPage(true) === SITE_DIR . "index.php") {
        return "rc-on rc-overlay rc-home-page";
    }
    return rc_is_sale_detail() ? "rc-on rc-overlay rc-sale-page" : "rc-on";
}

function rc_h($s)
{
    return htmlspecialcharsbx((string) $s);
}

function rc_opt($k)
{
    return \Bitrix\Main\Config\Option::get("aspro.allcorp3", $k, "", SITE_ID);
}

function rc_icon($name, $class = "")
{
    static $cache = [];
    if (!isset($cache[$name])) {
        $f = $_SERVER["DOCUMENT_ROOT"] . RC_DIR . "/icons/" . $name . ".svg";
        $cache[$name] = is_file($f) ? trim(file_get_contents($f)) : "";
    }
    $svg = $cache[$name];
    if ($svg === "") {
        return "";
    }
    $cls = trim("rc-ic rc-ic--" . $name . " " . $class);
    return str_replace(
        "<svg ",
        '<svg class="' . $cls . '" aria-hidden="true" focusable="false" ',
        $svg,
    );
}

function rc_phones()
{
    $r = [];
    $n = max(0, (int) rc_opt("HEADER_PHONES"));
    for ($i = 0; $i < $n; $i++) {
        $v = trim(rc_opt("HEADER_PHONES_array_PHONE_VALUE_" . $i));
        $d = preg_replace("/\D+/", "", $v);
        if ($d === "") {
            continue;
        }
        if (strlen($d) === 11 && $d[0] === "8") {
            $d = "7" . substr($d, 1);
        }
        $r[] = [
            "text" => $v,
            "href" => "tel:+" . $d,
            "nice" =>
                strlen($d) === 11
                    ? "+7 (" .
                        substr($d, 1, 3) .
                        ") " .
                        substr($d, 4, 3) .
                        " " .
                        substr($d, 7, 2) .
                        " " .
                        substr($d, 9, 2)
                    : $v,
        ];
    }
    return $r;
}

function rc_socials()
{
    $r = [];
    $map = [
        "tg" => ["SOCIAL_TELEGRAM", "Telegram"],
        "max" => ["SOCIAL_MAX", "MAX"],
        "wa" => ["SOCIAL_WHATS", "WhatsApp"],
        "yt" => ["SOCIAL_YOUTUBE", "YouTube"],
        "vk" => ["SOCIAL_VK", "ВКонтакте"],
    ];
    foreach ($map as $icon => [$opt, $title]) {
        $url = trim(rc_opt($opt));
        if ($url === "") {
            continue;
        }
        if ($icon === "wa" && !preg_match("#^https?://#", $url)) {
            $url = "https://wa.me/" . preg_replace("/\D+/", "", $url);
        }
        $r[] = ["icon" => $icon, "url" => $url, "title" => $title];
    }
    return $r;
}

function rc_socials_html($class = "")
{
    $out = "";
    foreach (rc_socials() as $s) {
        $out .=
            '<a class="rc-soc__item" href="' .
            rc_h($s["url"]) .
            '" target="_blank" rel="noopener nofollow" title="' .
            rc_h($s["title"]) .
            '" aria-label="' .
            rc_h($s["title"]) .
            '">' .
            rc_icon($s["icon"]) .
            "</a>";
    }
    return $out === ""
        ? ""
        : '<div class="rc-soc ' . rc_h($class) . '">' . $out . "</div>";
}

function rc_logo()
{
    foreach (["LOGO_IMAGE_WHITE", "LOGO_IMAGE"] as $k) {
        $v = @unserialize(rc_opt($k), ["allowed_classes" => false]);
        $id = is_array($v) ? (int) reset($v) : 0;
        if ($id > 0 && ($p = CFile::GetPath($id))) {
            return $p;
        }
    }
    return "";
}

// Включаемая область, которую можно править из админки (как в шаблоне Аспро).
function rc_inc($file)
{
    $GLOBALS["APPLICATION"]->IncludeFile(
        SITE_DIR . ltrim($file, "/"),
        [],
        ["MODE" => "html", "TEMPLATE" => "include_area.php"],
    );
}

// Кнопка всплывающей формы Аспро (обработчик data-event="jqm" — в general.js Аспро).
function rc_form_btn($formId, $formName, $text, $class = "rc-btn", $attrs = "")
{
    return '<button type="button" class="' .
        rc_h($class) .
        ' animate-load" data-event="jqm" data-param-id="' .
        (int) $formId .
        '" data-name="' .
        rc_h($formName) .
        '"' .
        ($attrs !== "" ? " " . $attrs : "") .
        ">" .
        $text .
        "</button>";
}

// «Скидка до 70% на …» → части для крупного вывода; null, если название другое.
function rc_sale_split($name)
{
    if (
        preg_match(
            "/^\s*(.*?\bдо)\s*[-−–]?\s*(\d{1,3})\s*%\s*(.*)$/iu",
            (string) $name,
            $m,
        )
    ) {
        return ["pre" => trim($m[1]), "num" => $m[2], "rest" => trim($m[3])];
    }
    return null;
}

// Цена из свойств Аспро: «158 400#CURRENCY#/м²» → «158 400 ₽/м²».
function rc_price($raw, $cur)
{
    $raw = trim((string) $raw);
    if ($raw === "") {
        return "";
    }
    // в свойстве валюта бывает экранирована дважды: &amp;#8381;
    $cur = html_entity_decode(html_entity_decode(trim((string) $cur), ENT_QUOTES, "UTF-8"), ENT_QUOTES, "UTF-8");
    // и без точки с запятой: &#8381 (браузер такое понимает, html_entity_decode — нет)
    $cur = preg_replace_callback(
        "/&#(\d{2,6});?/",
        function ($m) {
            return mb_chr((int) $m[1], "UTF-8");
        },
        $cur,
    );
    if ($cur === "") {
        $cur = "₽";
    }
    $s = preg_replace("/\s*#CURRENCY#/u", " " . $cur, $raw);
    return $s === $raw && !preg_match("/\D$/u", $raw) ? $raw . " " . $cur : $s;
}

function rc_num($raw)
{
    $s = preg_replace("/#CURRENCY#.*$/u", "", (string) $raw);
    $s = preg_replace("/[^\d.,]/u", "", $s);
    return $s === "" ? null : (float) str_replace(",", ".", $s);
}

/**
 * Товары каталога с нужными свойствами.
 * $ids — порядок вывода, если задан (связанные товары акции).
 */
function rc_products(array $filter, $limit = 8, array $ids = [])
{
    if (!\Bitrix\Main\Loader::includeModule("iblock")) {
        return [];
    }
    $filter = array_merge(
        [
            "IBLOCK_ID" => RC_CATALOG_IB,
            "ACTIVE" => "Y",
            "ACTIVE_DATE" => "Y",
        ],
        $filter,
    );
    $res = CIBlockElement::GetList(
        ["SORT" => "ASC", "ID" => "DESC"],
        $filter,
        false,
        $limit ? ["nTopCount" => $limit] : false,
        [
            "ID",
            "IBLOCK_ID",
            "NAME",
            "DETAIL_PAGE_URL",
            "PREVIEW_PICTURE",
            "DETAIL_PICTURE",
            "IBLOCK_SECTION_ID",
        ],
    );
    $items = [];
    while ($x = $res->GetNext()) {
        $items[$x["ID"]] = $x;
    }
    if (!$items) {
        return [];
    }
    $props = [];
    CIBlockElement::GetPropertyValuesArray(
        $props,
        RC_CATALOG_IB,
        ["ID" => array_keys($items)],
        [
            "CODE" => [
                "PRICE",
                "PRICEOLD",
                "ECONOMY",
                "PRICE_CURRENCY",
                "FILTER_PRICE",
                "ARTICLE",
                "STATUS",
                "HIT",
                "SALE_TEXT",
            ],
        ],
    );
    $sections = [];
    $secIds = array_unique(array_filter(array_column($items, "IBLOCK_SECTION_ID")));
    if ($secIds) {
        $s = CIBlockSection::GetList(
            [],
            ["IBLOCK_ID" => RC_CATALOG_IB, "ID" => $secIds],
            false,
            ["ID", "NAME"],
        );
        while ($x = $s->Fetch()) {
            $sections[$x["ID"]] = $x["NAME"];
        }
    }
    foreach ($items as $id => &$it) {
        $it["P"] = $props[$id] ?? [];
        $it["SECTION_NAME"] = $sections[$it["IBLOCK_SECTION_ID"]] ?? "";
    }
    unset($it);
    if ($ids) {
        $sorted = [];
        foreach ($ids as $id) {
            if (isset($items[$id])) {
                $sorted[$id] = $items[$id];
            }
        }
        $items = $sorted;
    }
    return array_values($items);
}

function rc_prop($it, $code, $key = "VALUE")
{
    $v = $it["P"][$code][$key] ?? "";
    return is_array($v) ? $v : (string) $v;
}

// Данные товара для корзины Аспро: JSON в data-item у обёртки, кнопка .buy_block .to_cart внутри.
function rc_item_data(array $it)
{
    return [
        "IBLOCK_ID" => (int) $it["IBLOCK_ID"],
        "ID" => (int) $it["ID"],
        "NAME" => $it["~NAME"],
        "DETAIL_PAGE_URL" => $it["~DETAIL_PAGE_URL"],
        "PREVIEW_PICTURE" => (string) $it["PREVIEW_PICTURE"],
        "DETAIL_PICTURE" => (string) $it["DETAIL_PICTURE"],
        "PROPERTY_FILTER_PRICE_VALUE" => rc_prop($it, "FILTER_PRICE"),
        "PROPERTY_PRICE_VALUE" => rc_prop($it, "PRICE"),
        "PROPERTY_PRICEOLD_VALUE" => rc_prop($it, "PRICEOLD"),
        "PROPERTY_PRICE_CURRENCY_VALUE" => rc_prop($it, "PRICE_CURRENCY") ?: "₽",
        "PROPERTY_ARTICLE_VALUE" => rc_prop($it, "ARTICLE"),
        "PROPERTY_STATUS_VALUE" => rc_prop($it, "STATUS", "VALUE_ENUM_ID"),
    ];
}

// Карточка товара. Кнопка «Заказать» — корзина Аспро: data-item + .buy_block .to_cart.
function rc_card(array $it)
{
    $cur = rc_prop($it, "PRICE_CURRENCY") ?: "₽";
    $price = rc_price(rc_prop($it, "PRICE"), $cur);
    $old = rc_price(rc_prop($it, "PRICEOLD"), $cur);
    $eco = rc_price(rc_prop($it, "ECONOMY"), $cur);
    if ($eco === "" && $price !== "" && $old !== "") {
        $p = rc_num(rc_prop($it, "PRICE"));
        $o = rc_num(rc_prop($it, "PRICEOLD"));
        if ($p !== null && $o !== null && $o > $p) {
            $eco = rc_price(number_format($o - $p, 0, ",", " "), $cur);
        }
    }
    $pic = (int) ($it["PREVIEW_PICTURE"] ?: $it["DETAIL_PICTURE"]);
    $src = "";
    if ($pic) {
        $r = CFile::ResizeImageGet(
            $pic,
            ["width" => 760, "height" => 540],
            BX_RESIZE_IMAGE_PROPORTIONAL,
        );
        $src = $r["src"] ?? "";
    }

    $stickers = "";
    $hits = (array) rc_prop($it, "HIT", "VALUE_XML_ID");
    $hitNames = (array) rc_prop($it, "HIT");
    foreach ($hits as $i => $xml) {
        $mod = ["SALE" => "sale", "NEW" => "new"][$xml] ?? "hit";
        $stickers .=
            '<span class="rc-sticker rc-sticker--' .
            $mod .
            '">' .
            rc_h($hitNames[$i] ?? "") .
            "</span>";
    }
    $saleText = trim(rc_prop($it, "SALE_TEXT"));
    if ($saleText !== "") {
        $isPct = preg_match("/^[-−–]?\s*\d{1,3}\s*%$/u", $saleText);
        $stickers .=
            '<span class="rc-sticker rc-sticker--' .
            ($isPct ? "off" : "hit") .
            '">' .
            rc_h($isPct ? "−" . preg_replace("/\D/", "", $saleText) . "%" : $saleText) .
            "</span>";
    }

    $statusXml = rc_prop($it, "STATUS", "VALUE_XML_ID");
    $status = rc_prop($it, "STATUS");
    $art = rc_prop($it, "ARTICLE");
    $url = rc_h($it["~DETAIL_PAGE_URL"]);
    ob_start(); ?>
<div class="rc-card" data-item="<?= rc_h(json_encode(rc_item_data($it))) ?>">
    <a class="rc-card__img" href="<?= $url ?>" tabindex="-1">
        <?php if ($src): ?><img src="<?= rc_h($src) ?>" alt="<?= rc_h($it["~NAME"]) ?>" loading="lazy" decoding="async"><?php endif; ?>
        <?php if ($stickers): ?><span class="rc-card__stickers"><?= $stickers ?></span><?php endif; ?>
    </a>
    <div class="rc-card__body">
        <?php if ($it["SECTION_NAME"] !== ""): ?><div class="rc-card__cat"><?= rc_h($it["SECTION_NAME"]) ?></div><?php endif; ?>
        <a class="rc-card__name" href="<?= $url ?>"><?= $it["NAME"] ?></a>
        <?php if ($status !== "" || $art !== ""): ?>
        <div class="rc-card__meta">
            <?php if ($status !== ""): ?><span class="rc-card__status rc-card__status--<?= rc_h($statusXml) ?>"><?= rc_h($status) ?></span><?php endif; ?>
            <?php if ($art !== ""): ?><span class="rc-card__art">Арт.&nbsp;<?= rc_h($art) ?></span><?php endif; ?>
        </div>
        <?php endif; ?>
        <div class="rc-card__bottom">
            <?php if ($price !== ""): ?>
            <div class="rc-card__price">
                <div class="rc-card__price-new"><?= rc_h($price) ?></div>
                <?php if ($old !== ""): ?>
                <div class="rc-card__price-row">
                    <span class="rc-card__price-old"><?= rc_h($old) ?></span>
                    <?php if ($eco !== ""): ?><span class="rc-card__eco"><?= rc_h($eco) ?></span><?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <div class="buy_block rc-card__buy">
                <div class="buttons">
                    <button type="button" class="rc-btn rc-btn--block to_cart animate-load" data-quantity="1"><span>Заказать</span></button>
                    <div class="in_cart rc-card__in-cart">
                        <a class="rc-btn rc-btn--block rc-btn--ghost" href="<?= rc_h(SITE_DIR . "cart/") ?>">В корзине</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php return ob_get_clean();
}

// Бегущая строка. Две одинаковые группы едут подряд; вслух читается только первая фраза.
// $until — время, после которого rc.js убирает строку и из сохранённой композитом страницы.
function rc_ticker($text, $mod, $until = 0)
{
    $copy = '<span aria-hidden="true">' . rc_h($text) . "</span>";
    return '<div class="rc-tick rc-tick--' .
        rc_h($mod) .
        '"' .
        ($until ? ' data-rc-until="' . (int) $until . '"' : "") .
        '><div class="rc-tick__g"><span>' .
        rc_h($text) .
        "</span>" .
        str_repeat($copy, 7) .
        '</div><div class="rc-tick__g" aria-hidden="true">' .
        str_repeat($copy, 8) .
        "</div></div>\n";
}

// Заголовок секции: маленькая строка сверху + крупный заголовок.
function rc_head($sub, $title, $tag = "h2")
{
    return '<div class="rc-head"><div class="rc-head__sub">' .
        rc_h($sub) .
        "</div><" .
        $tag .
        ' class="rc-head__title">' .
        rc_h($title) .
        "</" .
        $tag .
        "></div>";
}

// Ссылка «Смотреть каталог →» с линией слева.
function rc_more($href, $text)
{
    return '<div class="rc-more"><span class="rc-more__line"></span><a class="rc-more__link" href="' .
        rc_h($href) .
        '">' .
        rc_h($text) .
        rc_icon("arrow") .
        "</a></div>";
}
