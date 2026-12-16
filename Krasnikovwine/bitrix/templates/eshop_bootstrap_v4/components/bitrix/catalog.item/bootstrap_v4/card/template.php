<? if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use \Bitrix\Main\Localization\Loc;

/**
 * @global CMain $APPLICATION
 * @var array $arParams
 * @var array $item
 * @var array $actualItem
 * @var array $minOffer
 * @var array $itemIds
 * @var array $price
 * @var array $measureRatio
 * @var bool $haveOffers
 * @var bool $showSubscribe
 * @var array $morePhoto
 * @var bool $showSlider
 * @var bool $itemHasDetailUrl
 * @var string $imgTitle
 * @var string $productTitle
 * @var string $buttonSizeClass
 * @var CatalogSectionComponent $component
 */
 
	$preview_picture = CFile::ResizeImageGet($item['PREVIEW_PICTURE']['ID'], ['width'=>236, 'height'=>236], BX_RESIZE_IMAGE_PROPORTIONAL);
	
 ?>
<span class="product-item-image-slider-slide-container slide" id="<?=$itemIds['PICT_SLIDER']?>" style="display: none;"></span>
<span class="product-item-image-original" id="<?=$itemIds['PICT']?>" style="display: none;"></span>
<span class="product-item-image-alternative" id="<?=$itemIds['SECOND_PICT']?>" style="display: none;"></span>
<span class="product-item-image-slider-control-container" id="<?=$itemIds['PICT_SLIDER']?>_indicator" style="display: none;"></span>
<span class="product-item-button-container" id="<?=$itemIds['BASKET_ACTIONS']?>" style="display: none;"></span>

<div class="item-product__image">
    <div class="item-product__top">
		<? if(!empty($item['PROPERTIES']['god']['VALUE'])){ ?>
			<div class="item-product__year"><span>Год</span> <?=$item['PROPERTIES']['god']['VALUE']?></div>
		<? } ?>
		<?php if($price['RATIO_PRICE'] < $price['RATIO_BASE_PRICE']){ ?>
			<div class="item-product__discount">-<?=number_format(($price['RATIO_BASE_PRICE'] - $price['RATIO_PRICE'])*100/$price['RATIO_BASE_PRICE'], 0, '', '')?>%</div>
		<?php } ?>
    </div>
	<a href="<?=$item['DETAIL_PAGE_URL']?>" title="<?=$linkTitle?>"><img src="<?=$preview_picture['src']?>" alt="<?=$imgAlt?>" loading="lazy"></a>
	
</div>
<div class="item-products__values">
    <? if(!empty($item['PROPERTIES']['VOLUME']['VALUE'])){ ?>
	<div class="item-product__volume"><span>Объем</span><?=$item['PROPERTIES']['VOLUME']['VALUE']?> L</div>
	<? } ?>
	<? if(!empty($item['PROPERTIES']['FORTRESS']['VALUE'])){ ?>
	<div class="item-product__fortress"><span>Крепость</span><?=$item['PROPERTIES']['FORTRESS']['VALUE']?>&deg;</div>
	<? } ?>
</div>
<div class="item-product__name"><a href="<?=$item['DETAIL_PAGE_URL']?>" title="<?=$linkTitle?>"><?=$productTitle?></a></div>



<div class="item-product__country"><a href="/manufacturer/<?=$item['PROPERTIES']['MANUFACTURER']['VALUE_XML_ID']?>"<?if($brandTitle):?> title="<?=$brandTitle?>"<?endif?>><?=$item['PROPERTIES']['MANUFACTURER']['VALUE']?></a></div>
<? if(!empty($item['PROPERTIES']['STRANA']['VALUE'])){ ?>
<div class="item-product__place fv-icon-props-item">

    <!--<pre style="display: none">
        <?
            //var_dump($item['~IBLOCK_SECTION_ID']);
        ?>
    </pre> -->

	<?=$item['PROPERTIES']['STRANA']['VALUE']?>
	<?php
	//$flag_country = GetCountryPicture();
	if(isset($flag_country[$item['PROPERTIES']['STRANA']['VALUE']]) && !empty($flag_country[$item['PROPERTIES']['STRANA']['VALUE']])){
		echo '<img src="'. $flag_country[$item['PROPERTIES']['STRANA']['VALUE']] .'">';
	}
	?>
</div>
<? } ?>
<? if(!empty($item['PROPERTIES']['vozrast']['VALUE'])){ ?>
<div class="item-product__place">
	<?=(is_array($item['PROPERTIES']['vozrast']['VALUE']) ? implode(', ', $item['PROPERTIES']['vozrast']['VALUE']) : $item['PROPERTIES']['vozrast']['VALUE'])?>
</div>
<? } ?>
<? if(!empty($item['PROPERTIES']['SUGAR']['VALUE'])){ ?>
<div class="item-product__place">
	<? if(!empty($item['PROPERTIES']['SUGAR']['VALUE'])){ ?>
		<?=(is_array($item['PROPERTIES']['SUGAR']['VALUE']) ? implode(', ', $item['PROPERTIES']['SUGAR']['VALUE']) : $item['PROPERTIES']['SUGAR']['VALUE'])?>
	<? } ?>
</div>
<? } ?>
<div class="item-product__prices">
    <div class="item-product__price <?=($actualItem['CAN_BUY'] ? '' : 'item-product__price-not_available')?>" id="<?=$itemIds['PRICE']?>">
    	<?php if($actualItem['CAN_BUY']){ ?>
		<?=$price['PRINT_RATIO_PRICE']?>
		<?php }else{ ?>
		Нет в наличии
		<?php } ?>
    </div>
	<?php if($actualItem['CAN_BUY'] && $price['RATIO_PRICE'] < $price['RATIO_BASE_PRICE']){ ?>
		<div class="item-product__oldpprice"><?=$price['RATIO_BASE_PRICE']?></div>
	<?php } ?>
</div>
<input id="<?=$itemIds['QUANTITY']?>" type="hidden" name="<?=$arParams['PRODUCT_QUANTITY_VARIABLE']?>" value="<?=$measureRatio?>">
<!--<a href="#modal-consult" class="link-main fancybox" service="<?=htmlspecialchars(strip_tags($productTitle))?>">Консультация сомелье</a>-->
<?
	if ($actualItem['CAN_BUY']){
		$btn_class = ''; $btn_name = 'Зарезервировать';
		if(isset($arResult['BASKETITEMS'][$item['ID']])){
			$btn_name = 'Добавлен в корзину';
			$btn_class = 'is-card';
		}
?>
		<a href="javascript:void(0)" class="btn-main <?=$btn_class?> btn-add-cart" data-pid="<?=(int)$item['ID']?>" id="<?=$itemIds['BUY_LINK']?>" title="<?=$linkTitle?>"><?=$btn_name?></a>
<?
	}
	else{
?>
		<a nohref="#modal-order-later" class="btn-main no-fancybox" service="<?=htmlspecialchars(strip_tags($productTitle))?>">Ожидаем поступление<?//=$arParams['MESS_NOT_AVAILABLE']?></a>
<?
	}
	//print_r();
?>