<section class="catalog">
	<div class="container">
		<div class="title-section">Хиты продаж</div>
		<?
			include $_SERVER["DOCUMENT_ROOT"]."/catalog/_catalog_param.php";
			global $arrFilter;
			$_catalog_param = array_merge($_catalog_param, array(
				"FILTER_NAME" => "arrFilter",
				"SET_TITLE" => "N",
				"PAGE_ELEMENT_COUNT" => 10,
				"ELEMENT_SORT_FIELD" => "RAND",
				"ELEMENT_SORT_ORDER" => "asc",
				"ELEMENT_SORT_FIELD2" => "id",
				"ELEMENT_SORT_ORDER2" => "desc",
			));
			$arrFilter['=PROPERTY_POPULAR_VALUE'] = 'Да';
			$APPLICATION->IncludeComponent(
				"bitrix:catalog.section",
				"catalog_sliders",
				$_catalog_param,
				$component,
				array('HIDE_ICONS' => 'Y')
			);
		?>
	</div>
</section>