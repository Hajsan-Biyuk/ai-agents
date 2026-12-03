<? if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

/**
 * @var CBitrixComponentTemplate $this
 * @var CatalogElementComponent $component
 */

$component = $this->getComponent();
$arParams = $component->applyTemplateModifications();

// «Цена от»: по умолчанию выбрано самое дешёвое предложение — как минимальная цена в каталоге
if (!empty($arResult['OFFERS'])) {
	$minIndex = null;
	foreach ($arResult['OFFERS'] as $i => $offer) {
		$p = $offer['ITEM_PRICES'][$offer['ITEM_PRICE_SELECTED']]['RATIO_PRICE'] ?? 0;
		if ($p > 0 && $offer['CAN_BUY'] && ($minIndex === null || $p < $minPrice)) {
			$minIndex = $i;
			$minPrice = $p;
		}
	}
	if ($minIndex !== null) {
		$arResult['OFFERS_SELECTED'] = $minIndex;
	}
}