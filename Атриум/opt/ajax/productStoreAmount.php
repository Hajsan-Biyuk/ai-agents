<?define("STATISTIC_SKIP_ACTIVITY_CHECK", "true");?>
<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");?>
<?if(\Bitrix\Main\Loader::includeModule('aspro.max')):?>
	<?if($_POST["ELEMENT_ID"] && $USER->IsAuthorized()): // 18.12 склады — только авторизованным?>
		<?$elementID = $_POST["ELEMENT_ID"];?>
		<?if($_POST["OFFERS_ID"])
		{
			if($_GET["oid"])
			{
				$elementID = ((in_array($_GET["oid"], $_POST["OFFERS_ID"])) ? (int)$_GET["oid"] : current($_POST["OFFERS_ID"]));
			}
		}?>
		<?
			$result = \Bitrix\Catalog\Model\Product::getList(['select' => ['QUANTITY'], 'filter' => ['=ID' => $elementID]])->fetch();
			$totalCount = 0;
			if($result){
				$totalCount = $result['QUANTITY'];
			}
			
			$hasOffers = \CCatalogSKU::getExistOffers($elementID);
			if ($hasOffers && isset($hasOffers[$elementID]) && $hasOffers[$elementID]) {
				$offerResult = \CCatalogSKU::getInfoByProductIBlock($elementID);
				$dbOffers = \CIBlockElement::GetList(array(), array('IBLOCK_ID' => $offerResult['IBLOCK_ID'], 'PROPERTY_'.$offerResult['PROPERTY_ID'] => $elementID), false, false, array('ID', 'CATALOG_QUANTITY'));
				while ($offer = $dbOffers->Fetch()) {
					$totalCount += $offer['CATALOG_QUANTITY'];
				}
			}
			
			if($totalCount > 0)
			{
				$totalText = 'Есть в наличии: ';
			}
			else
			{
				$totalText = 'Нет в наличии: ';
			}
			
			$dbRes = CIBlockElement::GetByID($elementID);
			if($arElem = $dbRes->GetNext()){
				$SECTION_LIST = getSectionsParents($arElem['IBLOCK_SECTION_ID']);
				if(isset($SECTION_LIST[1237])){//плитка
					if($totalCount > 100) $totalCount = '100+';
					$totalCount2 = '100+';
				}
				else{//сантехника — всё, что не плитка (10.12: раздел 1087 обмен 1С расформировал 02.12; правило как в CMax::GetQuantityArray)
					if($totalCount > 20) $totalCount = '20+';
					$totalCount2 = '20+';
				}
			}
		?>
		<div class="stores_block_wrap combine">
			<div class="stores_block bordered rounded3 wo_image">
				<div class="stores_text_wrapp ">
					<div class="main_info "><span><a class="title_stores font_sm dark_link option-font-bold">Склад Симферополь</a></span></div>
				</div>
				<div class="item-stock "><span class="icon <?=($totalCount > 0 ? 'stock' : ' order')?>"></span><span class="value font_sxs"><?=$totalText?><?=$totalCount?></span></div>
			</div>
			<div class="stores_block bordered rounded3 wo_image">
				<div class="stores_text_wrapp ">
					<div class="main_info "><span><a class="title_stores font_sm dark_link option-font-bold">Склад Центральный</a></span></div>
				</div>
				<div class="item-stock "><span class="icon stock"></span><span class="value font_sxs">Есть в наличии: <?=$totalCount2?></span></div>
			</div>
		</div>
		
		<?/*$APPLICATION->IncludeComponent("bitrix:catalog.store.amount", "main", array(
				"PER_PAGE" => "10",
				"USE_STORE_PHONE" => $_POST["USE_STORE_PHONE"],
				"SCHEDULE" => $_POST["SCHEDULE"],
				"USE_MIN_AMOUNT" => $_POST["USE_MIN_AMOUNT"],
				"MIN_AMOUNT" => $_POST["MIN_AMOUNT"],
				"ELEMENT_ID" => $elementID,
				"STORE_PATH"  =>  $_POST["STORE_PATH"],
				"MAIN_TITLE"  =>  $_POST["MAIN_TITLE"],
				"MAX_AMOUNT"=>$_POST["MAX_AMOUNT"],
				"USE_ONLY_MAX_AMOUNT" => $_POST["USE_ONLY_MAX_AMOUNT"],
				"SHOW_EMPTY_STORE" => $_POST['SHOW_EMPTY_STORE'],
				"SHOW_GENERAL_STORE_INFORMATION" => $_POST['SHOW_GENERAL_STORE_INFORMATION'],
				"USE_ONLY_MAX_AMOUNT" => $_POST["USE_ONLY_MAX_AMOUNT"],
				"USER_FIELDS" => $_POST['USER_FIELDS'],
				"FIELDS" => $_POST['FIELDS'],
				"STORES" => $_POST['STORES'],
				"KEY_MAP" => \Bitrix\Main\Config\Option::get('fileman', 'yandex_map_api_key'),
				"STORE_AMOUNT_VIEW" => CMax::GetFrontParametrValue("STORE_AMOUNT_VIEW", $_POST["SITE_ID"]),
				"CACHE_GROUPS" => "Y",
				"STORES_FILTER_ORDER" => $_POST['STORES_FILTER_ORDER'],
				"STORES_FILTER" => $_POST['STORES_FILTER'],
				"CACHE_TYPE" => "N",
			),
			false
		);*/?>
	<?endif;?>
<?endif;?>
<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/epilog_after.php");?>