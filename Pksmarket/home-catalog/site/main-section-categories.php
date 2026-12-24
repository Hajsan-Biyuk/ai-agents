<?
// Каталог на главной — те же плитки, что на /catalog/ (шаблон catalog.section.list/bootstrap_v4).
// Раньше тут были разделы с галочкой UF_SHOW_MAIN, но её нет ни у одного раздела — блок был пустой, оставалась только «смотреть все».
global $APPLICATION;
$pksCityCode = function_exists('getCurrentCity') ? (string)getCurrentCity() : '';
$pksCityIn = ['krasnodar' => 'Краснодаре', 'simferopol' => 'Симферополе', 'mariupol' => 'Мариуполе'];
if (!isset($pksCityIn[$pksCityCode])) {
	$pksHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
	$pksCityCode = strpos($pksHost, 'simferopol.') === 0 ? 'simferopol' : (strpos($pksHost, 'mariupol.') === 0 ? 'mariupol' : 'krasnodar');
}
ob_start();
$APPLICATION->IncludeComponent(
	"bitrix:catalog.section.list",
	"bootstrap_v4",
	[
		"IBLOCK_TYPE" => "catalog",
		"IBLOCK_ID" => CATALOG,
		"CACHE_TYPE" => "A",
		"CACHE_TIME" => "3600",
		"CACHE_GROUPS" => "Y",
		"COUNT_ELEMENTS" => "N",
		"TOP_DEPTH" => "1",
		"SECTION_URL" => "/catalog/#SECTION_CODE_PATH#/",
		"VIEW_MODE" => "TILE",
		"ADD_SECTIONS_CHAIN" => "N",
	],
	false,
	["HIDE_ICONS" => "Y"]
);
$pksTiles = ob_get_clean();
// Нет плиток — нет и блока: ни заголовка, ни «смотреть все».
if (strpos($pksTiles, 'item-subcategory') !== false) {
?>
<div class="head-section">
	<h2 class="title-section">Каталог стройматериалов в <?=$pksCityIn[$pksCityCode]?></h2>
	<a href="/catalog/" class="link-page"> <span class="link-page__text">смотреть все</span> <span class="link-page__arrow"><img alt="" src="<?=TMPL_URL?>/img/arrow.svg"></span> </a>
</div>
<?=$pksTiles?>
<? } ?>
