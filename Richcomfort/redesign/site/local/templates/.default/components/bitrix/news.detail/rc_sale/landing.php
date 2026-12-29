<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}
// Посадка «Распродажа выставочных образцов» (макет Richcomfort/Посадка_распродажа_образцов_ЧИСТОВИК).
// Подключается из template.php: $lp — страница из «Распродажа образцов: тексты страницы» (все тексты и фото).
// Карточки — «Распродажа образцов: карточки кухонь» + цена, ссылка и корзина товара каталога:
// товар неактивен или «ПРОДАНО» — карточки нет, счётчики считаются по выведенным карточкам.
// Формы → /local/ajax/rc_sale_lead.php (инфоблок-форма, письмо, Telegram). Стили и скрипт — только здесь.
/** @var array $lp */

$asset = \Bitrix\Main\Page\Asset::getInstance();
$ver = fn($f) => (int) @filemtime($_SERVER["DOCUMENT_ROOT"] . RC_DIR . $f);
$asset->addString('<link href="' . RC_DIR . "/css/sale-lp.css?v=" . $ver("/css/sale-lp.css") . '" rel="stylesheet">');
$asset->addString('<script src="' . RC_DIR . "/js/sale-lp.js?v=" . $ver("/js/sale-lp.js") . '" defer></script>');

$P = $lp["P"];
$one = fn($c) => trim((string) ($P[$c]["~VALUE"] ?? ""));
$many = fn($c) => array_values(array_filter(array_map(fn($x) => trim((string) $x), (array) ($P[$c]["~VALUE"] ?? [])), "strlen"));
// поле «заголовок⏎текст» → [заголовок, текст]
$two = function ($s) {
    $l = preg_split('/\R/u', $s, 2);
    return [trim($l[0]), trim($l[1] ?? "")];
};
$img = function ($id, $w) {
    if (!$id) {
        return "";
    }
    $r = CFile::ResizeImageGet((int) $id, ["width" => $w, "height" => $w], BX_RESIZE_IMAGE_PROPORTIONAL);
    return $r["src"] ?? "";
};
$pimg = fn($c, $w) => $img((int) ($P[$c]["VALUE"] ?? 0), $w);
$rub = fn($v) => number_format($v, 0, ",", "\u{00A0}") . "\u{00A0}₽";

// ---------- карточки ----------
$rows = [];
$res = CIBlockElement::GetList(["SORT" => "ASC", "ID" => "ASC"], ["IBLOCK_CODE" => "rc_sale_lp_items", "ACTIVE" => "Y"], false, false, ["ID", "IBLOCK_ID", "NAME", "DETAIL_PICTURE"]);
while ($ob = $res->GetNextElement()) {
    $x = $ob->GetFields();
    $x["P"] = $ob->GetProperties();
    $rows[] = $x;
}
$pids = array_values(array_unique(array_filter(array_map(fn($x) => (int) $x["P"]["PRODUCT"]["VALUE"], $rows))));
$products = [];
foreach ($pids ? rc_products(["ID" => $pids], 0) : [] as $it) {
    $products[(int) $it["ID"]] = $it;
}
// товар с торговыми предложениями (цена не в самом товаре) — самое дешёвое активное предложение
$cheapestSku = function ($productId) {
    $ids = [];
    $r = CIBlockElement::GetProperty(RC_CATALOG_IB, $productId, [], ["CODE" => "LINK_SKU"]);
    while ($v = $r->Fetch()) {
        if ((int) $v["VALUE"]) {
            $ids[] = (int) $v["VALUE"];
        }
    }
    $best = null;
    $r = $ids ? CIBlockElement::GetList([], ["ID" => $ids, "ACTIVE" => "Y"], false, false, ["ID", "IBLOCK_ID", "NAME"]) : null;
    while ($r && ($ob = $r->GetNextElement())) {
        $s = $ob->GetFields();
        $s["P"] = $ob->GetProperties();
        $s["PRICE"] = rc_num($s["P"]["PRICE"]["VALUE"] ?? "");
        if ($s["PRICE"] !== null && (!$best || $s["PRICE"] < $best["PRICE"])) {
            $best = $s;
        }
    }
    return $best;
};

$cards = [];
foreach ($rows as $x) {
    $it = $products[(int) $x["P"]["PRODUCT"]["VALUE"]] ?? null;
    $saleText = $it ? trim(rc_prop($it, "SALE_TEXT")) : "";
    if (!$it || mb_stripos($saleText, "продан") !== false) {
        continue;
    }
    $data = rc_item_data($it);
    $p = rc_num(rc_prop($it, "PRICE"));
    $o = rc_num(rc_prop($it, "PRICEOLD"));
    if ($p === null && ($sku = $cheapestSku((int) $it["ID"]))) {
        $p = $sku["PRICE"];
        $o = rc_num($sku["P"]["PRICEOLD"]["VALUE"] ?? "");
        // в корзину — само предложение (оно и стоит этих денег)
        $data = array_merge($data, [
            "IBLOCK_ID" => (int) $sku["IBLOCK_ID"],
            "ID" => (int) $sku["ID"],
            "NAME" => $sku["~NAME"],
            "PROPERTY_PRICE_VALUE" => (string) $sku["P"]["PRICE"]["VALUE"],
            "PROPERTY_PRICEOLD_VALUE" => (string) ($sku["P"]["PRICEOLD"]["VALUE"] ?? ""),
            "PROPERTY_FILTER_PRICE_VALUE" => (string) ($sku["P"]["FILTER_PRICE"]["VALUE"] ?? ""),
            "PROPERTY_ARTICLE_VALUE" => (string) ($sku["P"]["ARTICLE"]["VALUE"] ?? ""),
        ]);
    }
    $pct = null;
    if ($p && $o && $o > $p) {
        $pct = (int) round((1 - $p / $o) * 100);
    } elseif (preg_match("/(\d{1,2})\s*%/u", $saleText, $m)) {
        $pct = (int) $m[1]; // старой цены нет — процент из «Текста с акцией» товара
    }
    $tags = (array) ($x["P"]["SHAPE"]["VALUE_XML_ID"] ?? []);
    if ($p !== null) {
        $tags[] = $p < 1e6 ? "p1" : ($p < 2e6 ? "p2" : "p3");
    }
    $label = trim((string) $x["P"]["SHAPE_LABEL"]["~VALUE"]);
    $cards[] = [
        "name" => $x["~NAME"],
        "title" => $x["~NAME"] . ($label !== "" ? " · " . $label : ""),
        "url" => $it["~DETAIL_PAGE_URL"],
        "img" => $img((int) ($x["DETAIL_PICTURE"] ?: ($it["PREVIEW_PICTURE"] ?: $it["DETAIL_PICTURE"])), 800),
        "p" => $p,
        "o" => $o && $p && $o > $p ? $o : null,
        "pct" => $pct,
        "tags" => $tags,
        "size" => trim((string) $x["P"]["SIZE"]["~VALUE"]),
        "fac" => trim((string) $x["P"]["FACADES"]["~VALUE"]),
        "gift" => trim((string) $x["P"]["GIFT"]["~VALUE"]),
        "data" => $data,
    ];
}
$prices = array_filter(array_column($cards, "p"), fn($v) => $v !== null);
$minPrice = $prices ? min($prices) : null;
$n = count($cards);
$plural = fn($n, $a, $b, $c) => $n % 10 === 1 && $n % 100 !== 11 ? $a : ($n % 10 >= 2 && $n % 10 <= 4 && ($n % 100 < 10 || $n % 100 >= 20) ? $b : $c);

// текст из админки: экранирование + подстановки {образцов}, {цена_от}
$t = fn($s) => strtr(rc_h($s), [
    "{образцов}" => $n . " " . $plural($n, "образец", "образца", "образцов"),
    "{цена_от}" => $minPrice !== null ? $rub($minPrice) : "",
]);
$tb = fn($s) => preg_replace('/\*\*(.+?)\*\*/u', '<b>$1</b>', $t($s)); // **жирный**

// ---------- контакты и настройки сайта ----------
$phones = rc_phones();
$phone = $phones[0] ?? null;
$soc = [];
foreach (rc_socials() as $s) {
    $soc[$s["icon"]] = $s["url"];
}
ob_start();
include $_SERVER["DOCUMENT_ROOT"] . SITE_DIR . "include/licenses_text.php";
$consentText = trim(ob_get_clean());
$captchaKey = rc_opt("USE_GOOGLE_RECAPTCHA") === "Y" && rc_opt("GOOGLE_RECAPTCHA_VERSION") === "3" ? rc_opt("GOOGLE_RECAPTCHA_PUBLIC_KEY") : "";

$consent = '<label class="lp-consent"><input type="checkbox" name="consent" value="Y" required><span>' . $consentText . "</span></label>";
$hp = '<input class="lp-hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">';
$err = '<p class="lp-err" role="alert" hidden></p>';
$ext = ' target="_blank" rel="noopener"';

$ico = [
    "tg" => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M21.9 4.6 18.7 19.7c-.2 1.1-.9 1.3-1.8.8l-4.9-3.6-2.4 2.3c-.3.3-.5.5-1 .5l.3-5 9.1-8.2c.4-.4-.1-.6-.6-.2L6.2 13.4l-4.8-1.5c-1-.3-1.1-1 .2-1.5L20.5 3c.9-.3 1.7.2 1.4 1.6z"/></svg>',
    "wa" => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2c-1.6 0-3.1-.4-4.4-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2c0 1.3.9 2.5 1 2.7.1.2 1.9 2.9 4.6 4 1.7.7 2.4.8 3.2.7.5-.1 1.5-.6 1.8-1.2.2-.6.2-1.1.1-1.2l-.5-.3z"/></svg>',
    "max" => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12.2 2C6.6 2 2.3 6 2.3 11.6c0 2.6.9 5 2.1 6.4.3.4.4 1 .2 1.5l-.6 1.6c-.2.5.3 1 .8.8l2.3-.9c.4-.2.9-.1 1.3.1 1.2.6 2.5.9 3.9.9 5.6 0 9.9-4 9.9-9.6S17.8 2 12.2 2zm0 15.3a5.7 5.7 0 1 1 0-11.4 5.7 5.7 0 0 1 0 11.4z"/></svg>',
    "cart" => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M3 4h2l2.4 11.2a1.5 1.5 0 0 0 1.5 1.2h8.6a1.5 1.5 0 0 0 1.5-1.1L21 8H6.2"/><circle cx="9.5" cy="20" r="1.3" fill="currentColor"/><circle cx="17.5" cy="20" r="1.3" fill="currentColor"/></svg>',
];
$msgNames = ["tg" => "Telegram", "wa" => "WhatsApp", "max" => "MAX"];
$fitIcons = [
    '<path d="M21.3 15.3 8.7 2.7a1 1 0 0 0-1.4 0L2.7 7.3a1 1 0 0 0 0 1.4l12.6 12.6a1 1 0 0 0 1.4 0l4.6-4.6a1 1 0 0 0 0-1.4z"/><path d="m7.5 10.5 2-2M10.5 13.5l2-2M13.5 16.5l2-2"/>',
    '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M17.5 14v7M14 17.5h7"/>',
    '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
    '<path d="m12 2 9 5-9 5-9-5z"/><path d="m3 12 9 5 9-5"/><path d="m3 17 9 5 9-5" stroke-dasharray="2 2.5"/>',
    '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7M7.5 8a2.5 2.5 0 0 1 0-5C10 3 12 8 12 8s2-5 4.5-5a2.5 2.5 0 0 1 0 5"/>',
];
$techIcons = [
    '<path d="M3 21h18M5 21V8l7-5 7 5v13"/><path d="M9 21v-6h6v6"/>',
    '<path d="M3 7h11v10H3zM14 10h4l3 3v4h-7z"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
    '<path d="M12 3a4 4 0 1 1 0 8 4 4 0 0 1 0-8zM4 21a8 8 0 0 1 16 0"/>',
];
$check = '<path d="M5 12.5l4.5 4.5L19 7.5"/>';
$svg = fn($paths) => '<svg viewBox="0 0 24 24" aria-hidden="true">' . $paths . "</svg>";

$filters = [["all", "Все"], ["str", "Прямые"], ["ang", "Угловые"], ["isl", "С островом"], ["p1", "До 1 млн ₽"], ["p2", "1–2 млн ₽"], ["p3", "От 2 млн ₽"]];
$consImg = $pimg("CONS_IMG", 1600);
?>
<div class="rc-lp" data-lp-endpoint="/local/ajax/rc_sale_lead.php" data-lp-captcha="<?= rc_h($captchaKey) ?>" data-lp-ym="<?= rc_h(rc_opt("YA_COUNTER_ID")) ?>">

<section class="lp-hero">
    <?php if ($src = $pimg("HERO_IMG", 1920)): ?><img class="lp-hero__bg" src="<?= rc_h($src) ?>" alt="" fetchpriority="high"><?php endif; ?>
    <div class="lp-w">
        <?php if ($one("HERO_TAG") !== ""): ?><p class="lp-tag"><span class="lp-dot"></span><?= $t($one("HERO_TAG")) ?></p><?php endif; ?>
        <h1 class="lp-h1"><?= $t($one("HERO_T1")) ?><?php if ($one("HERO_T2") !== ""): ?> <em><?= $t($one("HERO_T2")) ?></em><?php endif; ?><?= $one("HERO_T3") !== "" ? " " . $t($one("HERO_T3")) : "" ?></h1>
        <?php if ($one("HERO_TEXT") !== ""): ?><p class="lp-lead"><?= $t($one("HERO_TEXT")) ?></p><?php endif; ?>
        <?php if ($many("HERO_TICKS")): ?>
        <ul class="lp-ticks"><?php foreach ($many("HERO_TICKS") as $x): ?><li><?= $t($x) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
        <div class="lp-cta">
            <?php if ($one("HERO_BTN1") !== ""): ?><button type="button" class="lp-btn lp-btn--p" data-lp-consult><?= $t($one("HERO_BTN1")) ?></button><?php endif; ?>
            <?php if ($one("HERO_BTN2") !== ""): ?><a class="lp-btn lp-btn--g" href="#podbor"><?= $t($one("HERO_BTN2")) ?></a><?php endif; ?>
        </div>
        <?php if ($many("HERO_KPI")): ?>
        <div class="lp-kpis"><?php foreach ($many("HERO_KPI") as $x):
            [$a, $b] = $two($x); ?><div><b><?= $t($a) ?></b><?php if ($b !== ""): ?><span><?= $t($b) ?></span><?php endif; ?></div><?php endforeach; ?></div>
        <?php endif; ?>
    </div>
</section>

<?= $one("TICKER") !== "" ? rc_ticker($one("TICKER"), "sale") : "" ?>

<section class="lp-sec lp-cat" id="obrazcy"><div class="lp-w">
    <h2 class="lp-h2"><?= $t($one("CAT_TITLE")) ?></h2>
    <?php if ($one("CAT_TEXT") !== ""): ?><p class="lp-lead"><?= $t($one("CAT_TEXT")) ?></p><?php endif; ?>
    <?php if ($n > 1): ?>
    <div class="lp-flt" role="group" aria-label="Фильтр образцов">
        <?php foreach ($filters as [$f, $label]):
            $cnt = $f === "all" ? $n : count(array_filter($cards, fn($c) => in_array($f, $c["tags"], true)));
            if (!$cnt) {
                continue;
            } ?>
            <button type="button" data-f="<?= $f ?>" aria-pressed="<?= $f === "all" ? "true" : "false" ?>"><?= rc_h($label) ?><span><?= $cnt ?></span></button>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="lp-grid">
        <?php foreach ($cards as $c):
            $alt = "Выставочная кухня Häcker — " . $c["name"]; ?>
        <article class="lp-card" data-t="<?= rc_h(implode(" ", $c["tags"])) ?>" data-title="<?= rc_h($c["title"]) ?>" data-kitchen="<?= rc_h($c["name"] . ($c["p"] !== null ? " — " . $rub($c["p"]) : "")) ?>" data-item="<?= rc_h(json_encode($c["data"])) ?>">
            <a class="lp-card__ph" href="<?= rc_h($c["url"]) ?>"<?= $ext ?> aria-label="<?= rc_h($c["title"]) ?> — карточка на сайте">
                <?php if ($c["img"]): ?><img src="<?= rc_h($c["img"]) ?>" alt="<?= rc_h($alt) ?>" loading="lazy" decoding="async"><?php endif; ?>
                <?php if ($c["pct"]): ?><span class="lp-badge">−<?= $c["pct"] ?>%</span><?php endif; ?>
                <?php if ($one("CAT_STATUS") !== ""): ?><span class="lp-st"><span class="lp-dot"></span><?= $t($one("CAT_STATUS")) ?></span><?php endif; ?>
                <?php if ($c["gift"] !== ""): ?><span class="lp-gtag"><?= rc_h($c["gift"]) ?></span><?php endif; ?>
            </a>
            <div class="lp-card__bd">
                <h3 class="lp-card__t"><?php if ($one("CAT_BRAND") !== ""): ?><small><?= $t($one("CAT_BRAND")) ?></small><?php endif; ?><?= rc_h($c["title"]) ?></h3>
                <?php if ($c["p"] !== null): ?><div class="lp-pr"><b><?= $rub($c["p"]) ?></b><?php if ($c["o"]): ?><s><?= $rub($c["o"]) ?></s><?php endif; ?></div><?php endif; ?>
                <?php if ($c["o"]): ?><span class="lp-sv">Экономия <?= $rub($c["o"] - $c["p"]) ?></span><?php endif; ?>
                <?php if ($c["size"] !== "" || $c["fac"] !== ""): ?>
                <dl class="lp-sp">
                    <?php if ($c["size"] !== ""): ?><dt>Размер</dt><dd><?= rc_h($c["size"]) ?></dd><?php endif; ?>
                    <?php if ($c["fac"] !== ""): ?><dt>Фасады</dt><dd><?= rc_h($c["fac"]) ?></dd><?php endif; ?>
                </dl>
                <?php endif; ?>
                <div class="lp-act">
                    <button type="button" class="lp-btn lp-btn--p lp-btn--s" data-lp-book><?= $t($one("CAT_BOOK") ?: "Забронировать") ?></button>
                    <a class="lp-btn lp-btn--g lp-btn--s" href="<?= rc_h($c["url"]) ?>"<?= $ext ?>><?= $t($one("CAT_MORE") ?: "Подробнее") ?></a>
                    <div class="buy_block lp-buy"><div class="buttons">
                        <button type="button" class="lp-cart to_cart" data-quantity="1" title="В корзину" aria-label="Добавить <?= rc_h($c["name"]) ?> в корзину"><?= $ico["cart"] ?></button>
                        <div class="in_cart"><a class="lp-cart lp-cart--on" href="<?= rc_h(SITE_DIR . "cart/") ?>" title="В корзине" aria-label="<?= rc_h($c["name"]) ?> в корзине — перейти в корзину"><?= $ico["cart"] ?></a></div>
                    </div></div>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
</div></section>

<section class="lp-cons">
    <?php if ($consImg): ?><img class="lp-cons__bg" src="<?= rc_h($consImg) ?>" alt="" loading="lazy"><?php endif; ?>
    <div class="lp-w">
        <h2 class="lp-h2"><?= $t($one("CONS_TITLE")) ?></h2>
        <?php if ($one("CONS_TEXT") !== ""): ?><p class="lp-lead"><?= str_replace("{телефон}", $phone ? '<a class="lp-cph" href="' . rc_h($phone["href"]) . '">' . rc_h($phone["text"]) . "</a>" : "", $t($one("CONS_TEXT"))) ?></p><?php endif; ?>
        <div class="lp-msg">
            <?php foreach (["tg", "wa", "max"] as $k):
                if (empty($soc[$k])) {
                    continue;
                } ?>
                <a class="lp-msg--<?= $k ?>" href="<?= rc_h($soc[$k]) ?>"<?= $ext ?>><?= $ico[$k] . $msgNames[$k] ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="lp-sec lp-sec--m lp-alt lp-why" id="pochemu"><div class="lp-w lp-two">
    <div>
        <h2 class="lp-h2"><?= $t($one("WHY_TITLE")) ?></h2>
        <?php if ($one("WHY_TEXT") !== ""): ?><p class="lp-lead"><?= $t($one("WHY_TEXT")) ?></p><?php endif; ?>
        <div class="lp-pts">
            <?php foreach ($many("WHY_POINTS") as $i => $x):
                [$a, $b] = $two($x); ?>
            <div class="lp-pt"><i><?= $i + 1 ?></i><div><h3><?= $t($a) ?></h3><?php if ($b !== ""): ?><p><?= $t($b) ?></p><?php endif; ?></div></div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php if ($src = $pimg("WHY_IMG", 1200)): ?><div class="lp-ph3"><img src="<?= rc_h($src) ?>" alt="<?= rc_h($one("WHY_TITLE")) ?>" loading="lazy"></div><?php endif; ?>
</div></section>

<?php $cmpHead = $two($one("CMP_HEAD")); ?>
<section class="lp-sec lp-sec--m"><div class="lp-w">
    <h2 class="lp-h2"><?= $t($one("CMP_TITLE")) ?></h2>
    <?php if ($one("CMP_TEXT") !== ""): ?><p class="lp-lead"><?= $t($one("CMP_TEXT")) ?></p><?php endif; ?>
    <div class="lp-cmp">
        <div class="lp-cmp__r"><div></div><div><?= $t($cmpHead[0]) ?></div><div><?= $t($cmpHead[1]) ?></div></div>
        <?php foreach ($many("CMP_ROWS") as $x):
            $l = array_pad(array_map("trim", preg_split('/\R/u', $x, 3)), 3, ""); ?>
        <div class="lp-cmp__r"><div><?= $tb($l[0]) ?></div><div><?= $tb($l[1]) ?></div><div><?= $tb($l[2]) ?></div></div>
        <?php endforeach; ?>
    </div>
    <?php if ($one("CMP_NOTE") !== ""): ?><p class="lp-small lp-note"><?= $t($one("CMP_NOTE")) ?></p><?php endif; ?>
</div></section>

<section class="lp-fit" id="podbor">
    <?php if ($src = $pimg("FIT_IMG", 1600)): ?><img class="lp-bg" src="<?= rc_h($src) ?>" alt="" loading="lazy"><?php endif; ?>
    <div class="lp-w lp-two">
        <div>
            <h2 class="lp-h2"><?= $t($one("FIT_TITLE")) ?></h2>
            <?php if ($one("FIT_TEXT") !== ""): ?><p class="lp-lead"><?= $t($one("FIT_TEXT")) ?></p><?php endif; ?>
            <ul class="lp-plus">
                <?php foreach ($many("FIT_PLUS") as $i => $x): ?><li><?= $svg($fitIcons[$i] ?? $check) ?><span><?= $t($x) ?></span></li><?php endforeach; ?>
            </ul>
            <?php if ($one("FIT_NOTE") !== ""): ?><p class="lp-fit__note"><?= $t($one("FIT_NOTE")) ?></p><?php endif; ?>
        </div>
        <form class="lp-qz" data-lp-form="podbor" novalidate>
            <?= $hp ?>
            <div class="lp-steps"><span class="on"></span><span></span><span></span></div>
            <fieldset data-s="0">
                <legend><?= $t($one("QZ_Q1")) ?></legend>
                <div class="lp-opts"><?php foreach ($many("QZ_SHAPES") as $x): ?><label><input type="radio" name="shape" value="<?= rc_h($x) ?>"> <?= rc_h($x) ?></label><?php endforeach; ?></div>
            </fieldset>
            <fieldset data-s="1" hidden>
                <legend><?= $t($one("QZ_Q2")) ?></legend>
                <div class="lp-row2">
                    <label class="lp-fld"><span>Длина стены 1, см</span><input type="number" name="w1" inputmode="numeric" min="0" max="5000" placeholder="320"></label>
                    <label class="lp-fld"><span>Длина стены 2, см</span><input type="number" name="w2" inputmode="numeric" min="0" max="5000" placeholder="необязательно"></label>
                </div>
                <label class="lp-fld"><span>Или загрузите план, фото или проект дизайнера (до 15 МБ)</span><input type="file" name="plan" accept="image/*,.pdf,.dwg,.dxf"></label>
                <?php if ($many("QZ_CITIES")): ?>
                <label class="lp-fld"><span>Город</span><select name="city"><?php foreach ($many("QZ_CITIES") as $x): ?><option><?= rc_h($x) ?></option><?php endforeach; ?></select></label>
                <?php endif; ?>
            </fieldset>
            <fieldset data-s="2" hidden>
                <legend><?= $t($one("QZ_Q3")) ?></legend>
                <label class="lp-fld"><span>Имя</span><input type="text" name="name" autocomplete="given-name" maxlength="60" required></label>
                <label class="lp-fld"><span>Телефон</span><input type="tel" name="phone" autocomplete="tel" placeholder="+7 (___) ___-__-__" required></label>
                <?php if ($many("QZ_VIA")): ?>
                <div class="lp-opts lp-opts--via"><?php foreach ($many("QZ_VIA") as $i => $x): ?><label><input type="radio" name="via" value="<?= rc_h($x) ?>"<?= $i === 0 ? " checked" : "" ?>> <?= rc_h($x) ?></label><?php endforeach; ?></div>
                <?php endif; ?>
                <?php if ($one("QZ_NOTE") !== ""): ?><p class="lp-small"><?= $t($one("QZ_NOTE")) ?></p><?php endif; ?>
                <?= $consent ?>
            </fieldset>
            <?= $err ?>
            <div class="lp-qnav">
                <button type="button" class="lp-btn lp-btn--g lp-btn--s" data-lp-back hidden>Назад</button>
                <button type="button" class="lp-btn lp-btn--p" data-lp-next data-last="<?= $t($one("QZ_BTN") ?: "Отправить") ?>">Дальше</button>
            </div>
        </form>
    </div>
</section>

<section class="lp-sec lp-sec--m lp-appl" id="tehnika"><div class="lp-w lp-two">
    <?php if ($src = $pimg("TECH_IMG", 1200)): ?>
    <div class="lp-aph"><img src="<?= rc_h($src) ?>" alt="<?= rc_h($one("TECH_TITLE")) ?>" loading="lazy">
        <?php if ($one("TECH_BADGE_BIG") !== ""): ?><span class="lp-apb"><b><?= $t($one("TECH_BADGE_BIG")) ?></b><?= $t($one("TECH_BADGE")) ?></span><?php endif; ?>
    </div>
    <?php endif; ?>
    <div>
        <?php if ($one("TECH_EYEBROW") !== ""): ?><p class="lp-eyebrow"><?= $t($one("TECH_EYEBROW")) ?></p><?php endif; ?>
        <h2 class="lp-h2"><?= $t($one("TECH_TITLE")) ?></h2>
        <?php if ($one("TECH_TEXT") !== ""): ?><p class="lp-lead"><?= $t($one("TECH_TEXT")) ?></p><?php endif; ?>
        <?php if ($one("TECH_BRANDS") !== ""): ?><p class="lp-brands"><?= $t($one("TECH_BRANDS")) ?></p><?php endif; ?>
        <ul class="lp-apl">
            <?php foreach ($many("TECH_ITEMS") as $i => $x):
                [$a, $b] = $two($x); ?>
            <li><?= $svg($techIcons[$i] ?? $check) ?><span><b><?= $t($a) ?></b><?= $t($b) ?></span></li>
            <?php endforeach; ?>
        </ul>
        <?php if ($one("TECH_BTN") !== ""): ?><div class="lp-cta lp-cta--tech"><button type="button" class="lp-btn lp-btn--p" data-lp-consult><?= $t($one("TECH_BTN")) ?></button></div><?php endif; ?>
        <?php if ($one("TECH_NOTE") !== ""): ?><p class="lp-small lp-note"><?= $t($one("TECH_NOTE")) ?></p><?php endif; ?>
    </div>
</div></section>

<section class="lp-sec lp-sec--m lp-alt" id="kak"><div class="lp-w">
    <h2 class="lp-h2"><?= $t($one("BUY_TITLE")) ?></h2>
    <div class="lp-path">
        <?php foreach ($many("BUY_STEPS") as $x):
            [$a, $b] = $two($x); ?>
        <div><h3><?= $t($a) ?></h3><?php if ($b !== ""): ?><p><?= $t($b) ?></p><?php endif; ?></div>
        <?php endforeach; ?>
    </div>
</div></section>

<?php
$faq = $many("FAQ_ITEMS");
$half = (int) ceil(count($faq) / 2);
?>
<section class="lp-sec lp-sec--m" id="faq"><div class="lp-w">
    <h2 class="lp-h2"><?= $t($one("FAQ_TITLE")) ?></h2>
    <div class="lp-faq">
        <?php foreach ([array_slice($faq, 0, $half), array_slice($faq, $half)] as $col): ?>
        <div><?php foreach ($col as $x):
            [$q, $a] = $two($x); ?><details><summary><?= $t($q) ?></summary><?php if ($a !== ""): ?><p><?= nl2br($t($a), false) ?></p><?php endif; ?></details><?php endforeach; ?></div>
        <?php endforeach; ?>
    </div>
</div></section>

<section class="lp-fin" id="zapis">
    <?php if ($src = $pimg("VISIT_IMG", 1600)): ?><img class="lp-bg" src="<?= rc_h($src) ?>" alt="" loading="lazy"><?php endif; ?>
    <div class="lp-w lp-two">
        <div>
            <h2 class="lp-h2"><?= $t($one("VISIT_TITLE")) ?></h2>
            <?php if ($one("VISIT_TEXT") !== ""): ?><p class="lp-lead"><?= $t($one("VISIT_TEXT")) ?></p><?php endif; ?>
            <div class="lp-ct">
                <?php if ($one("VISIT_ADDRESS") !== ""): ?><div><span>Адрес</span><b><?= $t($one("VISIT_ADDRESS")) ?></b></div><?php endif; ?>
                <?php if ($one("VISIT_HOURS") !== ""): ?><div><span>Часы</span><b><?= $t($one("VISIT_HOURS")) ?></b></div><?php endif; ?>
                <?php if ($phones): ?><div><span>Телефон</span><b><?= implode(", ", array_map(fn($x) => '<a href="' . rc_h($x["href"]) . '">' . rc_h($x["text"]) . "</a>", $phones)) ?></b></div><?php endif; ?>
                <?php
                $msgLinks = [];
                foreach (["wa", "tg", "max"] as $k) {
                    if (!empty($soc[$k])) {
                        $msgLinks[] = '<a href="' . rc_h($soc[$k]) . '"' . $ext . ">" . $msgNames[$k] . "</a>";
                    }
                }
                if ($msgLinks): ?><div><span>Мессенджеры</span><b><?= implode(" · ", $msgLinks) ?></b></div><?php endif; ?>
            </div>
        </div>
        <form class="lp-box" data-lp-form="zapis" novalidate>
            <?= $hp ?>
            <h3 class="lp-box__t"><?= $t($one("VISIT_FORM_TITLE")) ?></h3>
            <div class="lp-zg">
                <label class="lp-fld"><span>Имя</span><input type="text" name="name" autocomplete="given-name" maxlength="60" required></label>
                <label class="lp-fld"><span>Телефон</span><input type="tel" name="phone" autocomplete="tel" placeholder="+7 (___) ___-__-__" required></label>
                <label class="lp-fld"><span>Какой образец интересует</span><select name="kitchen"><option value="">Пока не выбрал(а), помогите</option><?php foreach ($cards as $c): ?><option><?= rc_h($c["name"] . ($c["p"] !== null ? " — " . $rub($c["p"]) : "")) ?></option><?php endforeach; ?></select></label>
                <?php if ($many("VISIT_WHEN")): ?>
                <label class="lp-fld"><span>Когда удобно приехать</span><select name="visit"><?php foreach ($many("VISIT_WHEN") as $x): ?><option><?= rc_h($x) ?></option><?php endforeach; ?></select></label>
                <?php endif; ?>
            </div>
            <?= $consent ?>
            <?= $err ?>
            <button type="submit" class="lp-btn lp-btn--p lp-btn--wide"><?= $t($one("VISIT_BTN") ?: "Записаться") ?></button>
            <?php if ($one("VISIT_NOTE") !== ""): ?><p class="lp-small lp-note"><?= $t($one("VISIT_NOTE")) ?></p><?php endif; ?>
            <?php if ($one("VISIT_TG") !== ""): ?><label class="lp-small lp-check"><input type="checkbox" name="tg_news" value="Да"> <?= $t($one("VISIT_TG")) ?></label><?php endif; ?>
        </form>
    </div>
</section>

<?php if (($P["MB_ON"]["VALUE_XML_ID"] ?? "") === "Y"): ?>
<div class="rc-mbar lp-mbar">
    <?php if ($phone && $one("MB_CALL") !== ""): ?><a class="rc-hbtn rc-hbtn--line" href="<?= rc_h($phone["href"]) ?>"><?= $t($one("MB_CALL")) ?></a><?php endif; ?>
    <?php if (!empty($soc["wa"]) && $one("MB_WA") !== ""): ?><a class="rc-hbtn rc-hbtn--line" href="<?= rc_h($soc["wa"]) ?>"<?= $ext ?>><?= $t($one("MB_WA")) ?></a><?php endif; ?>
    <?php if ($one("MB_PICK") !== ""): ?><a class="rc-hbtn" href="#podbor"><?= $t($one("MB_PICK")) ?></a><?php endif; ?>
</div>
<?php endif; ?>

<dialog class="lp-dlg" aria-label="Заявка"><button type="button" class="lp-x" data-lp-close aria-label="Закрыть">×</button><div class="lp-dlg__c"></div></dialog>

<template id="lp-tpl-bron">
    <form class="lp-bk" data-lp-form="bron" novalidate>
        <img class="lp-bk__img" src="" alt="">
        <div class="lp-bki">
            <?= $hp ?>
            <input type="hidden" name="kitchen" value="">
            <p class="lp-small"><?= $t($one("BOOK_SUB")) ?></p>
            <h3 class="lp-bk__t" data-slot="title"></h3>
            <div class="lp-pr" data-slot="price"></div>
            <?php if ($one("BOOK_NOTE") !== ""): ?><p class="lp-small"><?= $t($one("BOOK_NOTE")) ?></p><?php endif; ?>
            <input type="text" name="name" placeholder="Имя" autocomplete="given-name" aria-label="Имя" maxlength="60" required>
            <input type="tel" name="phone" placeholder="+7 (___) ___-__-__" autocomplete="tel" aria-label="Телефон" required>
            <?= $consent ?>
            <?= $err ?>
            <button type="submit" class="lp-btn lp-btn--p"><?= $t($one("BOOK_BTN") ?: "Забронировать") ?></button>
        </div>
    </form>
</template>
<template id="lp-tpl-konsult">
    <form class="lp-bk" data-lp-form="konsult" novalidate>
        <?php if ($consImg): ?><img class="lp-bk__img" src="<?= rc_h($consImg) ?>" alt="Салон Rich Comfort"><?php endif; ?>
        <div class="lp-bki">
            <?= $hp ?>
            <input type="hidden" name="context" value="">
            <p class="lp-small"><?= $t($one("CM_SUB")) ?></p>
            <h3 class="lp-bk__t"><?= $t($one("CM_TITLE")) ?></h3>
            <?php if ($one("CM_TEXT") !== ""): ?><p class="lp-small"><?= $t($one("CM_TEXT")) ?></p><?php endif; ?>
            <input type="text" name="name" placeholder="Имя" autocomplete="given-name" aria-label="Имя" maxlength="60" required>
            <input type="tel" name="phone" placeholder="+7 (___) ___-__-__" autocomplete="tel" aria-label="Телефон" required>
            <?= $consent ?>
            <?= $err ?>
            <button type="submit" class="lp-btn lp-btn--p"><?= $t($one("CM_BTN") ?: "Получить консультацию") ?></button>
        </div>
    </form>
</template>
</div>
