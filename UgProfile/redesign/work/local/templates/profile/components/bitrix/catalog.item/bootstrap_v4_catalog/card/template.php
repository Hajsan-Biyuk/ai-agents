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

	$preview_picture = CFile::ResizeImageGet($item['PREVIEW_PICTURE']['ID'], ['width'=>300, 'height'=>300], BX_RESIZE_IMAGE_PROPORTIONAL);
	if(empty($preview_picture['src'])) $item['PREVIEW_PICTURE']['SRC'] = TMPL_URL . '/img/no_photo.png';
	else $item['PREVIEW_PICTURE']['SRC'] = $preview_picture['src'];
	
	//print_r($item['PROPERTIES']);
	//print_r($actualItem['DISPLAY_PROPERTIES']);
?>
<div class="badges">
	<?/*?><div class="badges__item">ХИТ ПРОДАЖ</div><?*/?>
</div>
<div class="item-catalog__slider">
	<? if(!empty($actualItem['MORE_PHOTO'])){ ?>
		<? foreach($item['MORE_PHOTO'] as $elem){ ?>
	<div>
		<a href="<?=$item['DETAIL_PAGE_URL']?>" class="item-catalog__image">
			<img src="<?=$elem['SRC']?>" alt="купить <?=$item['NAME']?> в ростове на дону" title="<?=$item['NAME']?> от производителя">
		</a>
	</div>
		<? } ?>
	<? } ?>
</div>
<div class="item-catalog__content">
	<a href="<?=$item['DETAIL_PAGE_URL']?>" class="item-catalog__title"><?=$productTitle?></a>
	<div class="item-catalog__text">
		<? if(!empty($actualItem['DISPLAY_PROPERTIES'])){ ?>
			<? foreach($actualItem['DISPLAY_PROPERTIES'] as $elem){ ?>
			<p><?=$elem['NAME']?>: <?=$elem['VALUE']?></p>
			<? } ?>
		<? } ?>
	</div>
	<div class="item-catalog__bottom">
		<div class="price-main">от <?=$price['PRINT_RATIO_PRICE']?>/<?=$actualItem['ITEM_MEASURE']['TITLE']?></div>
		<a href="#modal-b-click" class="btn-main btn-main_border fancybox js-b-click">Купить в 1 клик</a>
		<a href="<?=$item['DETAIL_PAGE_URL']?>" class="btn-main btn-main_border">Перейти</a><?/*?> <img src="<?=TMPL_URL?>/img/cart.svg" alt="alt"><?*/?>
	</div>
</div>

