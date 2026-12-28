<?php
/** Сетка товаров «Ходовые» на телефоне: те же карточки catalog.item, без слайдера. */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
/** @var array $arParams @var array $arResult @var CBitrixComponent $component */
if (empty($arResult['ITEMS'])) return;
?>
<div class="m-grid">
	<?php foreach ($arResult['ITEMS'] as $item) {
		$APPLICATION->IncludeComponent('bitrix:catalog.item', 'bootstrap_v4', [
			'RESULT' => ['ITEM' => $item, 'AREA_ID' => 'm_' . $item['ID'], 'TYPE' => 'card', 'BIG_LABEL' => 'N', 'BIG_DISCOUNT_PERCENT' => 'N', 'BIG_BUTTONS' => 'Y', 'SCALABLE' => 'N', 'USER_CART' => []],
			'PARAMS' => ['PRODUCT_DISPLAY_MODE' => $arParams['PRODUCT_DISPLAY_MODE'] ?? 'N', 'SKU_PROPS' => []] + $arParams,
		], $component, ['HIDE_ICONS' => 'Y']);
	} ?>
</div>
