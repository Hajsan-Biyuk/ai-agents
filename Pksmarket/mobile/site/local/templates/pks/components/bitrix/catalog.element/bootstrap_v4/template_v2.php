<?php
/**
 * Карточка товара v2 (pksmarket.ru, 12.2026). Вёрстка — макет /test_tovar/ от 19.11, данные — из полей товара.
 * Подключается из template.php после расчёта цены и SEO (там уже есть $name, $price, $showPrice, $brandName,
 * $elementSeoIntro), если карточка v2 включена для товара (v2_on.php). Данные готовит v2_data.php.
 * Общие тексты — включаемые области /include/pks_pdp_*.php (правятся в админке).
 */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$V2 = $arResult['V2'] ?? [];
$h = static function ($s) { return htmlspecialcharsbx((string)$s); };
$money = static function ($n) { return number_format((float)$n, 0, ',', ' ') . ' ₽'; };
$area = static function ($name) {
	global $APPLICATION;
	$APPLICATION->IncludeComponent('bitrix:main.include', '', ['AREA_FILE_SHOW' => 'file', 'PATH' => SITE_DIR . 'include/pks_pdp_' . $name . '.php'], false, ['HIDE_ICONS' => 'N']);
};

$id = (int)$arResult['ID'];
$priceVal = $showPrice ? (float)$price['RATIO_PRICE'] : 0.0;
$unit = (string)($V2['unit'] ?? 'шт');
$unitFor = ['лист' => 'за лист', 'шт' => 'за шт', 'м2' => 'за м²', 'м²' => 'за м²', 'п.м' => 'за п. м', 'м3' => 'за м³', 'м³' => 'за м³', 'уп' => 'за упаковку', 'упа' => 'за упаковку', 'упаковка' => 'за упаковку', 'лис' => 'за лист', 'рулон' => 'за рулон', 'канистра' => 'за канистру', 'мешок' => 'за мешок'];
$priceFor = $unit === '' ? '' : ($unitFor[$unit] ?? ('за ' . $unit));
$canBuy = !empty($arResult['CAN_BUY']);
$GLOBALS['PKS_CARD_ON_ORDER'] = !$canBuy; // под заказ — включаемые области не обещают доставку за 1–2 дня
$inCart = (int)($arResult['USER_CART'][$id] ?? 0);
$photos = $V2['photos'] ?? [];
if (!$photos) $photos = [TMPL_URL . '/img/no_photo.png'];
$specsShort = $V2['specs_short'] ?? [];
$qtyStart = $inCart > 0 ? $inCart : 1;
$orderTitle = $canBuy ? 'Быстрый заказ' : 'Под заказ';
$calcOn = $priceVal > 0 && (($V2['area'] ?? 0) > 0 || ($V2['length'] ?? 0) > 0);
?>
<link rel="stylesheet" href="<?=$templateFolder?>/v2.css?v=<?=@filemtime(__DIR__ . '/v2.css')?>">
<section class="tv page-card" id="<?=$itemIds['ID']?>">
  <div class="container">
    <?$APPLICATION->IncludeComponent('bitrix:breadcrumb', 'bootstrap_v4', ['PATH' => '', 'SITE_ID' => 's1', 'START_FROM' => '0']);?>

    <div class="tv-head">
      <?php if (($V2['brand'] ?? '') !== '') { ?>
      <div class="tv-brandline">
        <?php if (($V2['brand_url'] ?? '') !== '') { ?>
        <a class="tv-brand" href="<?=$h($V2['brand_url'])?>"><?=$h($V2['brand'])?> <i class="fas fa-chevron-right" style="font-size:10px"></i></a>
        <?php } else { ?>
        <span class="tv-brand"><?=$h($V2['brand'])?></span>
        <?php } ?>
      </div>
      <?php } ?>
      <h1 class="tv-h1"><?=$name?></h1>
      <div class="tv-sub">
        <?php $art = trim((string)($arResult['PROPERTIES']['ARTNUMBER']['VALUE'] ?: ($arResult['PROPERTIES']['CML2_ARTICLE']['VALUE'] ?? ''))); ?>
        <?php if ($art !== '') { ?><span>Код товара: <?=$h($art)?></span><?php } ?>
        <?php if (($V2['subtitle'] ?? '') !== '') { ?><span><?=$h($V2['subtitle'])?></span><?php } ?>
      </div>
    </div>

<?php if (function_exists('pksMob') && pksMob()) include TMPL_PATH . '/mob/buy.php'; ?>
    <div class="tv-grid">
      <div class="tv-gal">
        <div class="tv-gal-main" id="tvMain">
          <img id="tvMainImg" src="<?=$h($photos[0])?>" alt="<?=$h($arResult['~NAME'] ?? $name)?>" width="600" height="600">
        </div>
        <?php if (!empty($V2['badges'])) { ?>
        <div class="tv-badges"><?php foreach ($V2['badges'] as $b) { ?><span class="tv-badge<?=$b['gold'] ? ' tv-badge--gold' : ''?>"><?=$h($b['t'])?></span><?php } ?></div>
        <?php } ?>
        <div class="tv-fav js-followers-btn<?=(function_exists('is_followers') && is_followers($id)) ? ' active' : ''?>" product_id="<?=$id?>" title="В избранное"><i class="far fa-heart"></i></div>
        <div class="tv-thumbs" id="tvThumbs"><?php if (count($photos) > 1) foreach ($photos as $i => $src) { ?><button type="button" class="tv-thumb<?=$i === 0 ? ' on' : ''?>" data-src="<?=$h($src)?>"><img src="<?=$h($src)?>" alt="" loading="lazy"></button><?php } ?></div>
      </div>

      <aside class="tv-buy" id="tvBuy" product_id="<?=$id?>">
        <?php if ($priceVal > 0) { ?>
        <div class="tv-price"><b id="tvPrice"><?=$money($priceVal)?></b><span><?=$h($priceFor)?></span></div>
        <?php if (($V2['area'] ?? 0) > 0 && empty($V2['per_m2'])) { ?>
        <div class="tv-pm2">≈ <?=$money($priceVal / $V2['area'])?> за м² · <?=$h($unit === 'шт' ? 'одна единица' : $unit)?> <?=$h(pksV2Fmt($V2['area'], 2))?> м²</div>
        <?php } elseif (($V2['length'] ?? 0) > 0) { ?>
        <div class="tv-pm2">≈ <?=$money($priceVal / $V2['length'])?> за п. м · длина <?=$h(pksV2Fmt($V2['length'], 2))?> м</div>
        <?php } ?>
        <?php } else { ?>
        <div class="tv-price"><b class="tv-req">Цена по запросу</b></div>
        <?php } ?>
        <?php $area('vol'); ?>

        <div class="tv-stock<?=$canBuy ? ' tv-stock--ok' : ''?>"><span class="tv-dot<?=$canBuy ? ' tv-dot--ok' : ''?>"></span><?=$canBuy ? 'В наличии <small>· доставка 1–2 дня</small>' : 'Под заказ <small>· срок уточнит менеджер</small>'?></div>

        <?php if ($priceVal > 0) { ?>
        <div class="tv-qty">
          <div class="tv-step">
            <button type="button" id="tvMinus" aria-label="Меньше">−</button>
            <input type="number" id="tvQty" class="quantity-num" value="<?=$qtyStart?>" min="1" max="9999" inputmode="numeric" aria-label="Количество">
            <button type="button" id="tvPlus" aria-label="Больше">+</button>
          </div>
          <div class="tv-presets">
            <button type="button" class="tv-preset" data-q="10"><?=$h(pksV2Count(10, $unit))?></button>
            <?php if (($V2['pack'] ?? 0) > 1) { ?><button type="button" class="tv-preset" data-q="<?=(int)$V2['pack']?>"><?=$h($V2['pack_name'])?> · <?=(int)$V2['pack']?></button><?php } ?>
          </div>
        </div>
        <div class="tv-sum">
          <span>Итого</span><strong id="tvTotal"><?=$money($priceVal * $qtyStart)?></strong>
          <?php if (($V2['area'] ?? 0) > 0) { ?><span>Площадь</span><span id="tvArea"></span><?php } ?>
          <?php if (($V2['length'] ?? 0) > 0) { ?><span>Длина</span><span id="tvLen"></span><?php } ?>
          <?php if (($V2['weight'] ?? 0) > 0) { ?><span>Вес</span><span id="tvWeight"></span><?php } ?>
        </div>
        <?php } ?>

        <?php if ($canBuy && $priceVal > 0) { ?>
        <a href="#" class="tv-btn tv-btn--main js-buy-product"><i class="fas fa-shopping-cart"></i> <?=$inCart > 0 ? 'В корзине ' . $inCart . ' шт' : 'В корзину'?></a>
        <a href="#modal-buy-click" class="tv-btn tv-btn--ghost fancybox-buy-click js-tv-order" product="<?=$h($arResult['~NAME'] ?? $name)?>" data-form-title="Быстрый заказ">Купить в 1 клик</a>
        <?php } else { ?>
        <a href="#modal-buy-click" class="tv-btn tv-btn--main fancybox-buy-click js-tv-order" product="<?=$h($arResult['~NAME'] ?? $name)?>" data-form-title="<?=$orderTitle?>"><i class="fas fa-shopping-cart"></i> Оформить заказ</a>
        <?php } ?>

        <div class="tv-ship"><?php $area('ship'); ?></div>
        <?php $area('seller'); ?>
      </aside>

      <div class="tv-info">
        <?php if (!empty($V2['variants'])) {
          $cur = null; foreach ($V2['variants'] as $v) if ($v['on']) $cur = $v; ?>
        <p class="tv-lbl"><?=$h($V2['variant_group'] ?: 'Вариант')?>: <b><?=$h($cur['label'] ?? '')?></b></p>
        <div class="tv-chips">
          <?php foreach ($V2['variants'] as $v) { ?>
            <?php if ($v['on']) { ?><span class="tv-chip on"><?=$h($v['label'])?><?php if ($v['price'] > 0) { ?><small><?=$money($v['price'])?></small><?php } ?></span>
            <?php } else { ?><a class="tv-chip" href="<?=$h($v['url'])?>"><?=$h($v['label'])?><?php if ($v['price'] > 0) { ?><small><?=$money($v['price'])?></small><?php } ?></a><?php } ?>
          <?php } ?>
        </div>
        <?php } ?>

        <?php if ($specsShort) { ?>
        <p class="tv-lbl"><b>О товаре</b></p>
        <ul class="tv-specs">
          <?php foreach ($specsShort as $s) { ?><li><span><?=$h($s['n'])?></span><i></i><span><?=$h($s['v'])?></span></li><?php } ?>
        </ul>
        <a class="tv-more" href="#tv-tabs" data-open="specs">Все характеристики</a>
        <?php } ?>

        <div class="tv-perks">
          <?php foreach (array_slice($V2['highlights'] ?? [], 0, 2) as $p) { ?>
          <div class="tv-perk"><b><?=$h($p['v'])?></b><?=$h($p['d'])?></div>
          <?php } $area('perks'); ?>
        </div>
      </div>
    </div>

    <div class="tv-tabsbar" id="tv-tabs" role="tablist">
      <button class="tv-tab on" data-tab="desc" role="tab">Описание</button>
      <button class="tv-tab" data-tab="specs" role="tab">Характеристики</button>
      <button class="tv-tab" data-tab="ship" role="tab">Доставка и оплата</button>
    </div>

    <div class="tv-pane on" data-pane="desc">
      <div class="tv-doc">
        <div class="tv-doc-main">
          <span class="tv-eyebrow">Описание товара</span>
          <?php if (($V2['lead'] ?? '') !== '') { ?><p class="tv-lead"><?=$h($V2['lead'])?></p><?php } ?>
          <?php if (!empty($V2['facts'])) { ?>
          <div class="tv-facts">
            <?php foreach ($V2['facts'] as $f) { ?><div class="tv-fact"><b><?=$h($f['b'])?></b><span><?=$h($f['s'])?></span></div><?php } ?>
          </div>
          <?php } ?>
          <?=$V2['text'] ?? ''?>
          <?php if ($elementSeoIntro !== '') { ?><div class="tv-geo"><?=$elementSeoIntro?></div><?php } ?>
          <?php $area('disclaimer'); ?>
        </div>
        <aside class="tv-aside">
          <?php if ($specsShort) { ?>
          <div class="tv-aside-card">
            <h4>Ключевые параметры</h4>
            <ul><?php foreach (array_slice($specsShort, 0, 5) as $s) { ?><li><span><?=$h($s['n'])?></span><span><?=$h($s['v'])?></span></li><?php } ?></ul>
          </div>
          <?php } ?>
          <?php if (!empty($V2['use'])) { ?>
          <div class="tv-aside-card">
            <h4>Подходит для</h4>
            <div class="tv-use"><?php foreach ($V2['use'] as $u) { ?><span><?=$h($u)?></span><?php } ?></div>
          </div>
          <?php } ?>
        </aside>
      </div>
    </div>

    <div class="tv-pane" data-pane="specs">
      <div class="tv-spec-grid">
        <?php if (!empty($V2['specs'])) { ?>
        <div class="tv-spec-grp">
          <h4>Характеристики</h4>
          <dl><?php foreach ($V2['specs'] as $s) { ?><div><dt><?=$h($s['n'])?></dt><i class="l"></i><dd><?=$h($s['v'])?></dd></div><?php } ?></dl>
        </div>
        <?php } ?>
        <div class="tv-spec-grp">
          <h4>Общее</h4>
          <dl>
            <?php if (($V2['brand'] ?? '') !== '') { ?><div><dt>Бренд</dt><i class="l"></i><dd><?=$h($V2['brand'])?></dd></div><?php } ?>
            <?php if ($unit !== '') { ?><div><dt>Единица продажи</dt><i class="l"></i><dd><?=$h($unit)?></dd></div><?php } ?>
            <?php foreach (($V2['pack_specs'] ?? []) as $s) { ?><div><dt><?=$h($s['n'])?></dt><i class="l"></i><dd><?=$h($s['v'])?></dd></div><?php } ?>
          </dl>
        </div>
      </div>
      <div class="tv-spec-tools"><a data-open="desc" href="#tv-tabs"><i class="fas fa-align-left"></i> Описание</a><?php if ($calcOn) { ?><a href="#tvCalc"><i class="fas fa-calculator"></i> Рассчитать количество</a><?php } ?></div>
    </div>

    <div class="tv-pane" data-pane="ship">
      <?php $area('paytab'); ?>
    </div>

    <?php if ($calcOn) { $isArea = $V2['area'] > 0; ?>
    <div class="tv-sect" id="tvCalc">
      <div class="tv-calc">
        <div>
          <h2>Сколько нужно?</h2>
          <p><?=$isArea ? 'Введите площадь — посчитаем количество, вес и стоимость.' : 'Введите общую длину — посчитаем количество, вес и стоимость.'?></p>
          <div class="tv-calc-row">
            <div><label for="tvCalcArea"><?=$h($V2['calc_label'])?></label><div class="tv-calc-in"><input id="tvCalcArea" type="number" min="1" value="<?=$h(rtrim(rtrim(number_format((float)$V2['calc_default'], 2, '.', ''), '0'), '.'))?>" inputmode="decimal"><span><?=$isArea ? 'м²' : 'п. м'?></span></div></div>
            <div><label>Запас</label><div class="tv-seg" id="tvCalcRes"><button type="button" data-r="0">0%</button><button type="button" class="on" data-r="0.1">10%</button><button type="button" data-r="0.15">15%</button></div></div>
          </div>
        </div>
        <div class="tv-calc-out">
          <div><span>Количество</span><b><span id="tvCalcN">0</span> <span class="tv-calc-unit" id="tvCalcUnit"><?=$h($unit)?></span></b></div>
          <div><span>Стоимость</span><b id="tvCalcSum">0 ₽</b></div>
          <?php if (($V2['weight'] ?? 0) > 0) { ?><div><span>Вес</span><b id="tvCalcW">0 кг</b></div><?php } ?>
          <div><span><?=$isArea ? 'Площадь' : 'Длина'?></span><b id="tvCalcA">0</b></div>
          <button type="button" class="tv-btn tv-btn--main" id="tvCalcApply">Перенести в заказ</button>
          <div class="tv-calc-note"><?=$isArea ? (empty($V2['per_m2']) ? 'Одна единица — ' . $h(pksV2Fmt($V2['area'], 2)) . ' м².' : '') : 'Одна единица — ' . $h(pksV2Fmt($V2['length'], 2)) . ' м.'?> <?php $area('calc_note'); ?></div>
        </div>
      </div>
    </div>
    <?php } ?>

    <?php if (!empty($V2['faq'])) { ?>
    <div class="tv-sect">
      <h2>Вопросы и ответы</h2>
      <div class="tv-faq">
        <?php foreach ($V2['faq'] as $i => $q) { ?><details<?=$i === 0 ? ' open' : ''?>><summary><?=$h($q['v'])?></summary><p><?=$h($q['d'])?></p></details><?php } ?>
      </div>
    </div>
    <?php } ?>

    <?php if (!empty($V2['docs'])) { ?>
    <div class="tv-sect tv-sect--tight">
      <h2>Документы</h2>
      <div class="tv-docs">
        <?php foreach ($V2['docs'] as $d) { ?><a class="tv-docf" href="<?=$h($d['src'])?>" target="_blank" rel="noopener"><i class="far fa-file-pdf"></i><div><b><?=$h($d['name'])?></b><span><?=$h($d['meta'])?></span></div></a><?php } ?>
      </div>
    </div>
    <?php } ?>

    <?php if (!empty($V2['tags'])) { ?>
    <div class="tv-sect tv-sect--tight">
      <h2>Часто ищут</h2>
      <div class="tv-tags"><?php foreach ($V2['tags'] as $t) { ?><a href="<?=$h($t['d'] ?: '#')?>"><?=$h($t['v'])?></a><?php } ?></div>
    </div>
    <?php } ?>
  </div>
</section>

<?php
// Подборки — те же компоненты, что в прежней карточке: «С этим берут» (свойство RECOMMEND, иначе раздел UF_SOPUTKA) и «Похожие».
include $_SERVER['DOCUMENT_ROOT'] . '/catalog/_catalog_param.php';
global $arrFilter;
$v2Lists = [];
if (!empty($V2['recommend'])) {
	$v2Lists[] = ['title' => 'С этим берут', 'id' => 'catalog_recommendations', 'filter' => ['=ID' => $V2['recommend']]];
} else {
	$soputka = $arResult['IBLOCK_SECTION_ID'];
	if (function_exists('GetParentsSection')) {
		foreach ((array)GetParentsSection($arResult['IBLOCK_SECTION_ID']) as $sid) {
			$sl = CIBlockSection::GetList([], ['IBLOCK_ID' => CATALOG, 'ID' => $sid], false, ['ID', 'UF_*']);
			if (($sec = $sl->GetNext()) && !empty($sec['UF_SOPUTKA'])) $soputka = $sec['UF_SOPUTKA'];
		}
	}
	$v2Lists[] = ['title' => 'С этим берут', 'id' => 'catalog_recommendations', 'filter' => ['=SECTION_ID' => $soputka]];
}
$v2Lists[] = ['title' => 'Похожие товары', 'id' => 'catalog_similar', 'filter' => ['=SECTION_ID' => $arResult['IBLOCK_SECTION_ID'], '!ID' => $id]];
foreach ($v2Lists as $list) { ?>
<section class="catalog catalog--recommendations" id="<?=$list['id']?>">
  <div class="container">
    <div class="head-section"><h2 class="title-section"><?=$list['title']?></h2></div>
    <?php
    $arrFilter = $list['filter'];
    $APPLICATION->IncludeComponent('bitrix:catalog.section', 'slider-catalog', array_merge($_catalog_param, ['CACHE_TYPE' => 'A', 'FILTER_NAME' => 'arrFilter', 'SET_TITLE' => 'N', 'PAGE_ELEMENT_COUNT' => 10, 'ELEMENT_SORT_FIELD' => 'ID']), $component, ['HIDE_ICONS' => 'Y']);
    $arrFilter = [];
    ?>
  </div>
</section>
<?php if ($list['id'] === 'catalog_similar') { $APPLICATION->IncludeComponent('bitrix:main.include', '', ['AREA_FILE_SHOW' => 'file', 'PATH' => SITE_DIR . 'include/section-card-maintenance.php'], false, ['HIDE_ICONS' => 'Y']); } ?>
<?php } ?>

<div class="tv tv-bar" id="tvBar">
  <div class="tv-bar-p"><b id="tvBarPrice"><?=$priceVal > 0 ? $money($priceVal) : 'Цена по запросу'?></b><span><?=$priceFor !== '' ? $h($priceFor) . ' · ' : ''?><?=$canBuy ? 'в наличии' : 'под заказ'?></span></div>
  <a href="#tvBuy" class="tv-btn tv-btn--main" onclick="document.getElementById('tvBuy').scrollIntoView({behavior:'smooth',block:'center'});return false;">Заказать</a>
</div>
<div class="tv tv-lb" id="tvLb"><img id="tvLbImg" alt=""></div>

<script>window.pksV2 = <?=json_encode([
	'price' => $priceVal,
	'area' => (float)($V2['area'] ?? 0),
	'length' => (float)($V2['length'] ?? 0),
	'weight' => (float)($V2['weight'] ?? 0),
	'unit' => $unit,
	'forms' => pksV2Forms($unit),
	'name' => (string)($arResult['~NAME'] ?? $name),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE)?>;</script>
<script src="<?=$templateFolder?>/v2.js?v=<?=@filemtime(__DIR__ . '/v2.js')?>"></script>

<script type="application/ld+json"><?php
$pksHost = strtolower((string)preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
$pksOrigin = 'https://' . (preg_match('/^(?:[a-z0-9-]+\.)?pksmarket\.ru$/', $pksHost) ? $pksHost : 'pksmarket.ru'); // город = поддомен; чужой Host не попадёт в разметку
$pksAbs = static function ($src) use ($pksOrigin) { $src = (string)$src; return preg_match('#^https?://#i', $src) ? $src : $pksOrigin . '/' . ltrim($src, '/'); };
$schemaDesc = ($V2['lead'] ?? '') !== '' ? $V2['lead'] : trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string)($V2['text'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
$product = [
	'@context' => 'https://schema.org',
	'@type' => 'Product',
	'name' => html_entity_decode(strip_tags((string)$name), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
	'description' => mb_substr($schemaDesc, 0, 1000),
];
if (!empty($art)) $product['sku'] = $art;
if (!empty($V2['photos'])) $product['image'] = array_map($pksAbs, array_slice($V2['photos'], 0, 5));
$offer = [
	'@type' => 'Offer',
	'url' => $pksOrigin . $APPLICATION->GetCurPage(false),
	'priceCurrency' => (string)($price['CURRENCY'] ?? '' ?: 'RUB'),
	'availability' => $canBuy ? 'https://schema.org/InStock' : 'https://schema.org/BackOrder',
	'seller' => ['@type' => 'Organization', 'name' => 'ООО «ПКС»'],
];
if ($priceVal > 0) $offer['price'] = $priceVal;
if (($V2['brand'] ?? '') !== '') $product['brand'] = ['@type' => 'Brand', 'name' => $V2['brand']];
if ($priceVal > 0) $product['offers'] = $offer; // без цены Offer невалиден — не выводим
$props = [];
foreach (array_slice($V2['specs'] ?? [], 0, 10) as $s) $props[] = ['@type' => 'PropertyValue', 'name' => $s['n'], 'value' => $s['v']];
if ($props) $product['additionalProperty'] = $props;
echo json_encode($product, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE);
?></script>
<?php if (!empty($V2['faq'])) { ?>
<script type="application/ld+json"><?=json_encode([
	'@context' => 'https://schema.org',
	'@type' => 'FAQPage',
	'mainEntity' => array_map(static function ($q) { return ['@type' => 'Question', 'name' => $q['v'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q['d']]]; }, $V2['faq']),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE)?></script>
<?php } ?>
<?$APPLICATION->IncludeComponent('bitrix:main.include', '', ['AREA_FILE_SHOW' => 'file', 'PATH' => SITE_DIR . 'include/section-card-delivery.php'], false, ['HIDE_ICONS' => 'Y']);?>
