<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();?>
<? $this->setFrameMode( true ); ?>
<?if($arResult['ITEMS']):?>
<div class="swiper-catalog-wrapper">
	<div class="swiper swiper--catalog">
		<div class="swiper-wrapper">
		<?foreach($arResult["ITEMS"] as $arItem){?>
			<?
				$this->AddEditAction($arItem['ID'], $arItem['EDIT_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_EDIT"));
				$this->AddDeleteAction($arItem['ID'], $arItem['DELETE_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_DELETE"), array("CONFIRM" => GetMessage('CT_BNL_ELEMENT_DELETE_CONFIRM')));
			?>
			<?if( is_array($arItem["PREVIEW_PICTURE"]) ){?>
			<?
				// 29.12: крупный логотип (детальная) в тройном размере — на телефоне 120×60 было мутным; на экране держит 120×60 custom.css
				$preview_picture = CFile::ResizeImageGet($arItem['DETAIL_PICTURE']['ID'] ?? $arItem['PREVIEW_PICTURE']['ID'], ['width'=>360, 'height'=>180], BX_RESIZE_IMAGE_PROPORTIONAL);
				if(empty($preview_picture['src'])) $arItem['PREVIEW_PICTURE']['SRC'] = '/images/no_photo.png';
				else $arItem['PREVIEW_PICTURE']['SRC'] = $preview_picture['src'];
			?>
			<div class="swiper-slide">
				<a href="<?=$arItem["DETAIL_PAGE_URL"]?>" class="item-brand" id="<?=$this->GetEditAreaId($arItem['ID']);?>">
					<img class="lazy" data-src="<?=$arItem["PREVIEW_PICTURE"]["SRC"]?>" src="<?=\Aspro\Functions\CAsproMax::showBlankImg($arItem["PREVIEW_PICTURE"]["SRC"]);?>" alt="<?=$arItem["NAME"]?>">
				</a>
			</div>
			<?}?>
		<?}?>
		</div>				
	</div>
	<div class="btn-swipe swiper-button-prev"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><g clip-path="url(#clip0_2004_321)"><path d="M10.828 12L15.778 16.95L14.364 18.364L8 12L14.364 5.63599L15.778 7.04999L10.828 12Z" fill="#2B5840" /></g><defs><clipPath id="clip0_2004_321"><rect width="24" height="24" fill="white" /></clipPath></defs></svg></div>
	<div class="btn-swipe swiper-button-next"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><g clip-path="url(#clip0_2004_1768)"><path d="M13.172 12L8.222 16.95L9.636 18.364L16 12L9.636 5.63599L8.222 7.04999L13.172 12Z" fill="#2B5840" /></g><defs><clipPath id="clip0_2004_1768"><rect width="24" height="24" fill="white" transform="matrix(-1 0 0 1 24 0)" /></clipPath></defs></svg></div>
</div>
<?endif;?>