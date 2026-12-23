<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}
// Главная редизайна (вместо блоков главной Аспро). Всё наполнение — из инфоблоков и включаемых областей.
require_once __DIR__ . "/lib.php";
\Bitrix\Main\Loader::includeModule("iblock");
global $APPLICATION;

const RC_HERO_IB_CODE = "rc_main_hero"; // «Главный экран (главная страница)», ИБ 194
const RC_SERVICES_IB = 186;
const RC_DESIGN_SERVICE = "dizayn-proekt-kuhni-v-podarok";

$rcPlural = function ($n, $one, $few, $many) {
    $n = abs((int) $n) % 100;
    $d = $n % 10;
    if ($n > 10 && $n < 20) {
        return $many;
    }
    return $d === 1 ? $one : ($d >= 2 && $d <= 4 ? $few : $many);
};
$rcImg = function ($id, $w, $h, $crop = false) {
    if (!$id) {
        return "";
    }
    $r = CFile::ResizeImageGet(
        $id,
        ["width" => $w, "height" => $h],
        $crop ? BX_RESIZE_IMAGE_EXACT : BX_RESIZE_IMAGE_PROPORTIONAL,
    );
    return $r["src"] ?? "";
};

// --- данные ---
// Первый экран — инфоблок «Главный экран (главная страница)»: первый активный элемент
$hero = null;
$ob = CIBlockElement::GetList(
    ["SORT" => "ASC", "ID" => "ASC"],
    ["IBLOCK_CODE" => RC_HERO_IB_CODE, "ACTIVE" => "Y", "ACTIVE_DATE" => "Y"],
    false,
    ["nTopCount" => 1],
)->GetNextElement();
if ($ob) {
    $hero = $ob->GetFields();
    $hero["P"] = $ob->GetProperties();
}

$sales = [];
$r = CIBlockElement::GetList(
    ["SORT" => "ASC", "ACTIVE_FROM" => "DESC"],
    [
        "IBLOCK_ID" => RC_SALES_IB,
        "ACTIVE" => "Y",
        "ACTIVE_DATE" => "Y",
        "!PROPERTY_SHOW_ON_INDEX_PAGE" => false,
    ],
    false,
    ["nTopCount" => 3],
    ["ID", "NAME", "DETAIL_PAGE_URL", "PREVIEW_PICTURE", "DETAIL_PICTURE", "PROPERTY_SALE_NUMBER"],
);
while ($x = $r->GetNext()) {
    $x["SPLIT"] = rc_sale_split($x["~NAME"]);
    $sales[] = $x;
}

$tabs = [];
$hitEnum = [];
$e = CIBlockPropertyEnum::GetList(["SORT" => "ASC"], ["IBLOCK_ID" => RC_CATALOG_IB, "CODE" => "HIT"]);
while ($x = $e->Fetch()) {
    $hitEnum[$x["XML_ID"]] = $x;
}
$showEnum = CIBlockPropertyEnum::GetList([], [
    "IBLOCK_ID" => RC_CATALOG_IB,
    "CODE" => "SHOW_ON_INDEX_PAGE",
])->Fetch();
foreach (["SALE", "RECOMMEND", "NEW", "HIT"] as $xml) {
    if (empty($hitEnum[$xml])) {
        continue;
    }
    $filter = ["PROPERTY_HIT" => $hitEnum[$xml]["ID"]];
    if ($showEnum) {
        $filter["PROPERTY_SHOW_ON_INDEX_PAGE"] = $showEnum["ID"];
    }
    $items = rc_products($filter, 8);
    if ($items) {
        $tabs[] = ["name" => $hitEnum[$xml]["VALUE"], "items" => $items];
    }
}

// Картинки разделов: из админки; пока их нет — из макета (по символьному коду раздела).
// Раздел без картинки на главной не показываем (в макете 6 плиток с подготовленными фото).
$rcCatFallback = [
    "kukhni" => "cat-kukhni.webp",
    "bytovaya-tekhnika" => "cat-bytovaya-tekhnika.webp",
    "napolnye-pokrytiya" => "cat-napolnye-pokrytiya.webp",
    "mebel" => "cat-mebel.webp",
    "zepter" => "cat-zepter.webp",
    "decor" => "cat-decor.webp",
];
$cats = [];
$r = CIBlockSection::GetList(
    ["SORT" => "ASC", "NAME" => "ASC"],
    ["IBLOCK_ID" => RC_CATALOG_IB, "DEPTH_LEVEL" => 1, "ACTIVE" => "Y", "GLOBAL_ACTIVE" => "Y", "CNT_ACTIVE" => "Y"],
    true,
    ["ID", "NAME", "CODE", "PICTURE", "SECTION_PAGE_URL"],
);
while ($x = $r->GetNext()) {
    if ((int) $x["ELEMENT_CNT"] === 0) {
        continue;
    }
    $src = $rcImg((int) $x["PICTURE"], 1032, 760, true);
    if ($src === "" && isset($rcCatFallback[$x["CODE"]])) {
        $src = RC_DIR . "/img/" . $rcCatFallback[$x["CODE"]];
    }
    if ($src === "") {
        continue;
    }
    $x["SRC"] = $src;
    $cats[] = $x;
}

$design = CIBlockElement::GetList(
    [],
    ["IBLOCK_ID" => RC_SERVICES_IB, "CODE" => RC_DESIGN_SERVICE, "ACTIVE" => "Y"],
    false,
    ["nTopCount" => 1],
    ["ID", "NAME", "PREVIEW_TEXT", "DETAIL_PAGE_URL"],
)->GetNext();

$rcPhones = rc_phones();

// Режим работы для блока контактов: строка про парковку — под телефонами, как в макете
$rcSchedule = [];
$rcParking = "";
$raw = (string) @file_get_contents($_SERVER["DOCUMENT_ROOT"] . SITE_DIR . "include/contacts-site-schedule.php");
foreach (preg_split('/<br\s*\/?>|\R/iu', strip_tags($raw, "<br>")) as $line) {
    $line = trim(html_entity_decode($line));
    if ($line === "") {
        continue;
    }
    if (mb_stripos($line, "парков") !== false) {
        $rcParking = $line;
    } else {
        $rcSchedule[] = $line;
    }
}
?>
<div class="rc-home">

<?php if ($hero):
    $hp = $hero["P"];
    $hv = fn($code) => trim((string) ($hp[$code]["~VALUE"] ?? ""));
    $heroBg = $rcImg((int) $hero["DETAIL_PICTURE"], 1920, 1920);
    $heroTicks = array_filter(array_map("trim", (array) ($hp["TICKS"]["~VALUE"] ?? [])), "strlen");
    $heroKpi = [];
    foreach ((array) ($hp["KPI"]["~VALUE"] ?? []) as $i => $v) {
        if (trim($v) !== "") {
            $heroKpi[] = [trim($v), trim((string) ($hp["KPI"]["~DESCRIPTION"][$i] ?? ""))];
        }
    }
    $heroBtns = [["BTN1", "rc-hbtn"], ["BTN2", "rc-hbtn rc-hbtn--line"]];
    $heroCardImg = $rcImg((int) $hp["CARD_IMAGE"]["VALUE"], 1200, 1200);
    $heroPhone = $rcPhones[0] ?? null;
    ?>
<section class="rc-first">
    <?php if ($heroBg !== ""): ?><img class="rc-first__bg" src="<?= rc_h($heroBg) ?>" alt="" fetchpriority="high"><?php endif; ?>
    <div class="rc-wrap rc-first__in">
        <div class="rc-first__main">
            <?php if ($hv("BADGE") !== ""): ?><p class="rc-first__pill"><?= rc_h($hv("BADGE")) ?></p><?php endif; ?>
            <h1 class="rc-first__title"><?= rc_h($hero["~NAME"]) ?><?php if ($hv("TITLE_ACCENT") !== ""): ?> <em><?= rc_h($hv("TITLE_ACCENT")) ?></em><?php endif; ?></h1>
            <?php if (trim($hero["~PREVIEW_TEXT"]) !== ""): ?><p class="rc-first__text"><?= nl2br(rc_h(trim($hero["~PREVIEW_TEXT"]))) ?></p><?php endif; ?>
            <?php if ($heroTicks): ?>
                <ul class="rc-first__ticks">
                    <?php foreach ($heroTicks as $t): ?><li><?= rc_h($t) ?></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <div class="rc-first__cta">
                <?php foreach ($heroBtns as [$code, $cls]):
                    if ($hv($code . "_TEXT") !== "" && $hv($code . "_LINK") !== ""): ?>
                        <a class="<?= $cls ?>" href="<?= rc_h($hv($code . "_LINK")) ?>"><?= rc_h($hv($code . "_TEXT")) ?></a>
                    <?php endif;
                endforeach; ?>
            </div>
        </div>
        <?php if ($hv("CARD_LINK") !== ""): ?>
            <a class="rc-first__card" href="<?= rc_h($hv("CARD_LINK")) ?>">
                <?php if ($heroCardImg !== ""): ?><img src="<?= rc_h($heroCardImg) ?>" alt="<?= rc_h($hv("CARD_TITLE")) ?>"><?php endif; ?>
                <span class="rc-first__card-body">
                    <?php if ($hv("CARD_BIG") !== ""): ?><b class="rc-first__card-big"><?= rc_h($hv("CARD_BIG")) ?></b><?php endif; ?>
                    <?php if ($hv("CARD_TITLE") !== ""): ?><span class="rc-first__card-title"><?= rc_h($hv("CARD_TITLE")) ?></span><?php endif; ?>
                    <?php if ($hv("CARD_TEXT") !== ""): ?><span class="rc-first__card-text"><?= rc_h($hv("CARD_TEXT")) ?></span><?php endif; ?>
                    <?php if ($hv("CARD_MORE") !== ""): ?><span class="rc-first__card-more"><?= rc_h($hv("CARD_MORE")) ?> →</span><?php endif; ?>
                </span>
            </a>
        <?php endif; ?>
        <?php if ($heroKpi): ?>
            <div class="rc-first__kpi">
                <?php foreach ($heroKpi as [$num, $label]): ?>
                    <div><b><?= rc_h($num) ?></b><?php if ($label !== ""): ?><span><?= rc_h($label) ?></span><?php endif; ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ($hv("KPI_NOTE") !== ""): ?><p class="rc-first__note"><?= rc_h($hv("KPI_NOTE")) ?></p><?php endif; ?>
    </div>
</section>
<?php if (($hp["MBAR_ON"]["VALUE_XML_ID"] ?? "") === "Y"): ?>
    <div class="rc-mbar">
        <?php if ($heroPhone && $hv("MBAR_CALL") !== ""): ?><a class="rc-hbtn rc-hbtn--line" href="<?= rc_h($heroPhone["href"]) ?>"><?= rc_h($hv("MBAR_CALL")) ?></a><?php endif; ?>
        <?php if ($hv("MBAR_TEXT") !== "" && $hv("MBAR_LINK") !== ""): ?><a class="rc-hbtn" href="<?= rc_h($hv("MBAR_LINK")) ?>"><?= rc_h($hv("MBAR_TEXT")) ?></a><?php endif; ?>
    </div>
<?php endif; ?>
<?php else: ?>
<h1 class="rc-sr"><?php $APPLICATION->ShowTitle(false); ?></h1>
<?php endif; ?>

<?php if ($tabs): ?>
<section class="rc-sec rc-sec--arc rc-products">
    <div class="rc-wrap">
        <?= rc_head("каталог", "продукция") ?>
        <div class="rc-bar">
            <div class="rc-tabs" role="tablist">
                <?php foreach ($tabs as $i => $t): ?>
                    <button class="rc-tab<?= $i === 0 ? " is-active" : "" ?>" type="button" role="tab" aria-selected="<?= $i === 0 ? "true" : "false" ?>" data-rc-tab="<?= $i ?>"><?= rc_h($t["name"]) ?></button>
                <?php endforeach; ?>
            </div>
            <?= rc_more(SITE_DIR . "product/", "Смотреть каталог") ?>
        </div>
        <?php foreach ($tabs as $i => $t): ?>
            <div class="rc-grid rc-grid--4" role="tabpanel" data-rc-panel="<?= $i ?>"<?= $i === 0 ? "" : " hidden" ?>>
                <?php foreach ($t["items"] as $it) {
                    echo rc_card($it);
                } ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php if ($cats): ?>
<section class="rc-sec rc-sec--arc rc-cats">
    <div class="rc-wrap">
        <div class="rc-intro">
            <?= rc_head("продукция", "Каталог товаров") ?>
            <div class="rc-intro__row">
                <div class="rc-intro__text"><?php rc_inc("include/mainpage/text-under-title/sections-list.php"); ?></div>
                <?= rc_more(SITE_DIR . "product/", "Весь каталог") ?>
            </div>
        </div>
        <div class="rc-grid rc-grid--3">
            <?php foreach ($cats as $c): ?>
                <a class="rc-tile" href="<?= rc_h($c["~SECTION_PAGE_URL"]) ?>">
                    <?php if ($c["SRC"]): ?><img src="<?= rc_h($c["SRC"]) ?>" alt="<?= rc_h($c["~NAME"]) ?>" loading="lazy" decoding="async"><?php endif; ?>
                    <span class="rc-tile__name"><?= $c["NAME"] ?></span>
                    <span class="rc-tile__cnt"><?= number_format((int) $c["ELEMENT_CNT"], 0, ",", " ") ?> <?= $rcPlural($c["ELEMENT_CNT"], "товар", "товара", "товаров") ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($design):
    $dName = preg_replace('/^Дизайн\s+проект/u', "Дизайн-проект", $design["~NAME"]);
    $dTail = "";
    if (preg_match('/^(.*?)\s+(в подарок)$/iu', $dName, $m)) {
        $dName = $m[1];
        $dTail = $m[2];
    }
    ?>
<section class="rc-design" style="--rc-img:url('<?= RC_DIR ?>/img/bg-design.webp')">
    <div class="rc-wrap">
        <div class="rc-design__content">
            <div class="rc-design__sub">при покупке кухни</div>
            <h2 class="rc-design__title"><?= rc_h($dName) ?><?php if ($dTail !== ""): ?> <span><?= rc_h($dTail) ?></span><?php endif; ?></h2>
            <?php if (trim(strip_tags($design["~PREVIEW_TEXT"])) !== ""): ?><div class="rc-design__text"><?= $design["PREVIEW_TEXT"] ?></div><?php endif; ?>
            <div class="rc-features rc-features--2">
                <div class="rc-feature"><?= rc_icon("shape") ?><span>Индивидуальная планировка</span></div>
                <div class="rc-feature"><?= rc_icon("pantone") ?><span>Подбор материалов</span></div>
                <div class="rc-feature"><?= rc_icon("move") ?><span>3D-визуализация</span></div>
                <div class="rc-feature"><?= rc_icon("message") ?><span>Профессиональные рекомендации</span></div>
            </div>
            <div class="rc-actions">
                <?= rc_form_btn(155, "callback", "Получить проект", "rc-btn rc-btn--lg") ?>
                <a class="rc-link-arrow" href="<?= rc_h($design["~DETAIL_PAGE_URL"]) ?>">Подробнее<?= rc_icon("arrow") ?></a>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($sales): ?>
<section class="rc-sec rc-sec--arc rc-sales">
    <div class="rc-wrap">
        <div class="rc-intro">
            <?= rc_head("акции", "Максимум выгоды") ?>
            <div class="rc-intro__row">
                <div class="rc-intro__text"><?php rc_inc("include/mainpage/text-under-title/sale-list.php"); ?></div>
                <?= rc_more(SITE_DIR . "sales/", "Все акции") ?>
            </div>
        </div>
        <?php foreach ($sales as $s):
            $pic = (int) ($s["DETAIL_PICTURE"] ?: $s["PREVIEW_PICTURE"]);
            $src = $rcImg($pic, 1600, 1000); ?>
            <div class="rc-promo">
                <?php if ($src): ?><img class="rc-promo__bg" src="<?= rc_h($src) ?>" alt="" loading="lazy" decoding="async"><?php endif; ?>
                <div class="rc-promo__content">
                    <?php if ($s["SPLIT"]): ?>
                        <div class="rc-chip"><?= rc_h($s["SPLIT"]["pre"]) ?></div>
                        <div class="rc-promo__num">-<?= rc_h($s["SPLIT"]["num"]) ?>%</div>
                        <div class="rc-promo__text"><?= rc_h($s["SPLIT"]["rest"]) ?></div>
                    <?php else: ?>
                        <div class="rc-promo__text"><?= $s["NAME"] ?></div>
                    <?php endif; ?>
                    <a class="rc-btn rc-btn--lg" href="<?= rc_h($s["~DETAIL_PAGE_URL"]) ?>">Подробнее</a>
                </div>
            </div>
        <?php
        endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="rc-sec rc-sec--arc rc-contacts">
    <div class="rc-wrap">
        <?= rc_head("как нас найти", "Контакты") ?>
        <div class="rc-contacts__box">
            <div class="rc-contacts__info">
                <div class="rc-ci">
                    <div class="rc-ci__label">Адрес</div>
                    <div class="rc-ci__value rc-ci__value--lg"><?php rc_inc("include/contacts-site-address.php"); ?></div>
                </div>
                <?php if ($rcSchedule): ?>
                <div class="rc-ci">
                    <div class="rc-ci__label">Режим работы</div>
                    <?php foreach ($rcSchedule as $line): ?>
                        <div class="rc-ci__value"><?= rc_h($line) ?></div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <?php if ($rcPhones): ?>
                <div class="rc-ci">
                    <div class="rc-ci__label">Телефон</div>
                    <?php foreach ($rcPhones as $p): ?>
                        <a class="rc-ci__value" href="<?= rc_h($p["href"]) ?>"><?= rc_h($p["text"]) ?></a>
                    <?php endforeach; ?>
                    <?php if ($rcParking !== ""): ?><div class="rc-ci__note"><?= rc_h($rcParking) ?></div><?php endif; ?>
                </div>
                <?php endif; ?>
                <div class="rc-ci rc-ci--plain">
                    <div class="rc-ci__label">Email</div>
                    <div class="rc-ci__value"><?php rc_inc("include/contacts-site-email.php"); ?></div>
                </div>
            </div>
            <div class="rc-contacts__map"><?php rc_inc("include/contacts-site-map-yandex.php"); ?></div>
        </div>
    </div>
</section>

<section class="rc-lead" id="zayavka" style="--rc-img:url('<?= RC_DIR ?>/img/bg-form.webp')">
    <div class="rc-wrap"><div class="rc-lead__inner">
        <div class="rc-lead__info">
            <?= rc_head("форма связи", "Оставьте заявку") ?>
            <div class="rc-lead__text"><?php rc_inc("include/mainpage/text-under-title/form-list.php"); ?></div>
            <div class="rc-features rc-features--3">
                <div class="rc-feature rc-feature--col"><?= rc_icon("phone-line") ?><span>Быстрая связь</span></div>
                <div class="rc-feature rc-feature--col"><?= rc_icon("chat-quote") ?><span>Консультация специалиста</span></div>
                <div class="rc-feature rc-feature--col"><?= rc_icon("calendar") ?><span>Удобное планирование</span></div>
            </div>
        </div>
        <div class="rc-lead__form">
            <?php $APPLICATION->IncludeComponent(
                "aspro:form.allcorp3",
                "form-list",
                [
                    "IBLOCK_TYPE" => "aspro_allcorp3_form",
                    "IBLOCK_ID" => "aspro_allcorp3_callback",
                    "AJAX_MODE" => "Y",
                    "AJAX_OPTION_JUMP" => "N",
                    "AJAX_OPTION_STYLE" => "N",
                    "AJAX_OPTION_HISTORY" => "N",
                    "CACHE_TYPE" => "A",
                    "CACHE_TIME" => "100000",
                    "AJAX_OPTION_ADDITIONAL" => "",
                    "SEND_BUTTON_NAME" => "Отправить заявку",
                    "SEND_BUTTON_CLASS" => "btn btn-default btn-lg",
                    "COMPONENT_TEMPLATE" => "form-list",
                    "WEBFORM_ID" => "aspro_allcorp3_callback",
                    "DISPLAY_CLOSE_BUTTON" => "Y",
                    "CLOSE_BUTTON_NAME" => "Отправить еще",
                    "CACHE_GROUPS" => "Y",
                    "CENTERED" => "N",
                    "LIGHT_TEXT" => "N",
                    "LIGHTEN_DARKEN" => "N",
                    "COMPOSITE_FRAME_MODE" => "A",
                    "COMPOSITE_FRAME_TYPE" => "AUTO",
                    "SUBTITLE" => "",
                    "TITLE" => "",
                    "TYPE_BLOCK" => "",
                    "SHOW_PREVIEW_TEXT" => "N",
                ],
                false,
            ); ?>
        </div>
    </div></div>
</section>

</div>
