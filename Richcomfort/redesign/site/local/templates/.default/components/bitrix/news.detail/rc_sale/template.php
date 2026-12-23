<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}
// Детальная акции по макету. Тексты — из «Подробного описания» акции:
// абзацы до первого заголовка — вводный текст; заголовок + список — карточки
// (жирное начало пункта — заголовок карточки); абзац после списка — плашка с призывом.
require_once $_SERVER["DOCUMENT_ROOT"] . "/local/templates/.default/rc/lib.php";

// Посадка вместо обычной детальной: активная страница из «Распродажа образцов: тексты страницы»,
// привязанная к этой акции. ?rc_lp=1 — предпросмотр неактивной (композит такую страницу не кеширует).
$lpPreview = ($_GET["rc_lp"] ?? "") === "1";
$lpFilter = ["IBLOCK_CODE" => "rc_sale_lp", "PROPERTY_SALE" => (int) $arResult["ID"]];
if (!$lpPreview) {
    $lpFilter += ["ACTIVE" => "Y", "ACTIVE_DATE" => "Y"];
}
$lpOb = CIBlockElement::GetList(["ACTIVE" => "DESC", "SORT" => "ASC"], $lpFilter, false, ["nTopCount" => 1])->GetNextElement();
if ($lpOb) {
    if ($lpPreview) {
        \Bitrix\Main\Composite\Page::getInstance()->markNonCacheable();
    }
    $lp = $lpOb->GetFields();
    $lp["P"] = $lpOb->GetProperties();
    include __DIR__ . "/landing.php";
    return;
}

$split = rc_sale_split($arResult["~NAME"]);
$bg = $arResult["DETAIL_PICTURE"]["SRC"] ?? ($arResult["PREVIEW_PICTURE"]["SRC"] ?? "");

// --- разбор описания на блоки ---
$blocks = [];
$html = $arResult["DETAIL_TEXT_TYPE"] === "html" ? $arResult["~DETAIL_TEXT"] : nl2br(htmlspecialcharsbx($arResult["~DETAIL_TEXT"]));
if (trim(strip_tags($html)) !== "") {
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div id="rc-root">' . $html . "</div>", LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $root = $doc->getElementById("rc-root");
    $inner = function ($node) use ($doc) {
        $s = "";
        foreach ($node->childNodes as $c) {
            $s .= $doc->saveHTML($c);
        }
        return trim($s);
    };
    $para = "";
    $flush = function () use (&$para, &$blocks) {
        $t = trim(preg_replace('/^(<br\s*\/?>\s*)+|(<br\s*\/?>\s*)+$/i', "", trim($para)));
        if (trim(strip_tags($t)) !== "") {
            $blocks[] = ["type" => "p", "html" => $t];
        }
        $para = "";
    };
    foreach ($root ? $root->childNodes : [] as $n) {
        $tag = $n instanceof DOMElement ? strtolower($n->tagName) : "";
        if (preg_match("/^h[1-6]$/", $tag)) {
            $flush();
            $blocks[] = ["type" => "h", "text" => trim($n->textContent)];
        } elseif ($tag === "ul" || $tag === "ol") {
            $flush();
            $items = [];
            foreach ($n->childNodes as $li) {
                if (!($li instanceof DOMElement) || strtolower($li->tagName) !== "li") {
                    continue;
                }
                $title = "";
                foreach ($li->childNodes as $c) {
                    if ($c instanceof DOMText && trim($c->textContent) === "") {
                        continue;
                    }
                    if ($c instanceof DOMElement && in_array(strtolower($c->tagName), ["b", "strong"], true)) {
                        $title = trim($c->textContent);
                        $li->removeChild($c);
                    }
                    break;
                }
                $body = trim(preg_replace('/^\s*[:：—–-]\s*/u', "", $inner($li)));
                $items[] = ["title" => rtrim($title, " :："), "body" => $body];
            }
            if ($items) {
                $blocks[] = ["type" => "list", "items" => $items];
            }
        } elseif ($tag === "p" || $tag === "div") {
            $flush();
            $para = $inner($n);
            $flush();
        } else {
            $para .= $doc->saveHTML($n);
        }
    }
    $flush();
}

// вводный текст — абзацы до первого заголовка/списка
$lead = [];
while ($blocks && $blocks[0]["type"] === "p") {
    $lead[] = array_shift($blocks)["html"];
}

// связанные товары — как в шаблонах Аспро (свойства LINK_GOODS / LINK_GOODS_FILTER)
$goods = [];
if (class_exists("\\Aspro\\Allcorp3\\Functions\\CAsproAllcorp3")) {
    $linked = \Aspro\Allcorp3\Functions\CAsproAllcorp3::getCrossLinkedItems(
        $arResult,
        ["LINK_GOODS", "LINK_GOODS_FILTER"],
        ["LINK_SALE"],
        $arParams,
    );
    $ids = array_values(array_filter(array_map("intval", (array) ($linked["VALUE"] ?? $linked))));
    if ($ids) {
        $goods = rc_products(["ID" => $ids], 0, $ids);
    }
}

$icons = ["price-tag", "shield", "pen", "alarm"];
$listNo = 0;
$ctaDone = false;
$goodsShown = false;

$goodsSection = function () use ($goods) {
    ?>
    <section class="rc-sec rc-sec--arc rc-sale-goods">
        <div class="rc-wrap">
            <?= rc_head("акция", "товары по акции") ?>
            <div class="rc-grid rc-grid--4"><?php foreach ($goods as $it) {
                echo rc_card($it);
            } ?></div>
        </div>
    </section>
    <?php
};
// товары — после первой плашки с призывом (как в макете), остальное описание — ниже товаров
$renderGoods = function () use ($goods, &$goodsShown, $goodsSection) {
    if ($goodsShown || !$goods) {
        return;
    }
    $goodsShown = true;
    echo "</div></section>";
    $goodsSection();
    echo '<section class="rc-sec rc-sec--arc rc-sale rc-sale--more"><div class="rc-wrap">';
};
?>
<section class="rc-shero">
    <?php if ($bg): ?><img class="rc-shero__bg" src="<?= rc_h($bg) ?>" alt="" fetchpriority="high"><?php endif; ?>
    <div class="rc-wrap rc-shero__inner">
        <nav class="rc-crumbs" aria-label="Хлебные крошки">
            <a href="<?= SITE_DIR ?>">Главная</a><span>/</span><a href="<?= rc_h($arResult["~LIST_PAGE_URL"] ?: SITE_DIR . "sales/") ?>">Акции</a><span>/</span><span aria-current="page"><?= $arResult["NAME"] ?></span>
        </nav>
        <h1 class="rc-shero__title">
            <?php if ($split): ?>
                <span class="rc-chip"><?= rc_h($split["pre"]) ?></span>
                <span class="rc-shero__num">-<?= rc_h($split["num"]) ?>%</span>
                <span class="rc-shero__rest"><?= rc_h($split["rest"]) ?></span>
            <?php else: ?>
                <?= $arResult["NAME"] ?>
            <?php endif; ?>
        </h1>
    </div>
</section>

<section class="rc-sec rc-sec--arc rc-sale">
    <div class="rc-wrap">
        <div class="rc-sale__top">
            <div class="rc-sale__about">
                <div class="rc-head">
                    <div class="rc-head__sub rc-head__sub--green">подробнее об акции</div>
                    <?php if (trim(strip_tags($arResult["~PREVIEW_TEXT"])) !== ""): ?>
                        <h2 class="rc-head__title"><?= strip_tags($arResult["~PREVIEW_TEXT"]) ?></h2>
                    <?php endif; ?>
                </div>
                <?php foreach ($lead as $p): ?><div class="rc-sale__lead"><?= $p ?></div><?php endforeach; ?>
            </div>
            <?php if ($split): ?>
                <div class="rc-badge rc-badge--box">
                    <span class="rc-badge__num"><span class="rc-badge__pre">до</span>-<?= rc_h($split["num"]) ?>%</span>
                    <span class="rc-badge__text"><?= rc_h($split["rest"]) ?></span>
                </div>
            <?php endif; ?>
        </div>

        <?php foreach ($blocks as $bi => $b): ?>
            <?php if ($b["type"] === "h"): ?>
                <h3 class="rc-sale__h"><?= rc_h($b["text"]) ?></h3>
            <?php elseif ($b["type"] === "list"):
                $listNo++; ?>
                <div class="rc-points<?= $listNo > 1 ? " rc-points--plain" : "" ?>">
                    <?php foreach ($b["items"] as $i => $it): ?>
                        <div class="rc-point">
                            <?php if ($listNo === 1): ?><?= rc_icon($icons[$i % count($icons)]) ?><?php endif; ?>
                            <div class="rc-point__body">
                                <?php if ($it["title"] !== ""): ?><div class="rc-point__title"><?= rc_h($it["title"]) ?></div><?php endif; ?>
                                <?php if (trim(strip_tags($it["body"])) !== ""): ?><div class="rc-point__text"><?= $it["body"] ?></div><?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="rc-note<?= !$ctaDone ? " rc-note--cta" : "" ?>">
                    <div class="rc-note__text"><?= $b["html"] ?></div>
                    <?php if (!$ctaDone):
                        $ctaDone = true; ?>
                        <?= rc_form_btn(155, "callback", "Получить консультацию", "rc-btn rc-btn--lg") ?>
                    <?php endif; ?>
                </div>
                <?php if ($listNo >= 1 && $bi < count($blocks) - 1) {
                    // товары между частями описания; если описание кончилось — товары ниже, без пустой секции
                    $renderGoods();
                } ?>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php if (!$ctaDone): ?>
            <div class="rc-note rc-note--cta">
                <div class="rc-note__text">Свяжитесь с нами, чтобы узнать подробности акции.</div>
                <?= rc_form_btn(155, "callback", "Получить консультацию", "rc-btn rc-btn--lg") ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php if (!$goodsShown && $goods) {
    $goodsSection();
} ?>
