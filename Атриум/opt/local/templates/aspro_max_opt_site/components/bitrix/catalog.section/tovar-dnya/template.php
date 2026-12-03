<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
/** ТЗ п.5: «Товар дня» — товар с флажком «Товар дня (главная опта)» в админке, с переходом в карточку. */
$this->setFrameMode(true);
$item = $arResult['ITEMS'][0] ?? null;
if (!$item) return;
$price = $item['ITEM_PRICES'][$item['ITEM_PRICE_SELECTED']] ?? null;
$pic = $item['PREVIEW_PICTURE']['ID'] ?? ($item['DETAIL_PICTURE']['ID'] ?? 0);
$img = $pic ? CFile::ResizeImageGet($pic, ['width' => 640, 'height' => 640], BX_RESIZE_IMAGE_PROPORTIONAL) : null;
$this->AddEditAction($item['ID'], $item['EDIT_LINK'], CIBlock::GetArrayByID($item['IBLOCK_ID'], 'ELEMENT_EDIT'));
?>
<a href="<?=$item['DETAIL_PAGE_URL']?>" class="opt-day" id="<?=$this->GetEditAreaId($item['ID'])?>">
	<span class="opt-day__info">
		<span class="opt-day__badge">Товар дня</span>
		<span class="opt-day__bottom">
			<span class="opt-day__name"><?=$item['NAME']?></span>
			<?if($price && $price['RATIO_PRICE'] > 0):?>
				<span class="opt-day__prices">
					<span class="opt-day__price"><?=$price['PRINT_RATIO_PRICE']?></span>
					<?if($price['RATIO_BASE_PRICE'] > $price['RATIO_PRICE']):?>
						<span class="opt-day__old"><?=$price['PRINT_RATIO_BASE_PRICE']?></span>
					<?endif;?>
				</span>
				<span class="opt-day__tag">Перейти к товару</span>
			<?endif;?>
		</span>
	</span>
	<span class="opt-day__image">
		<?if(!empty($img['src'])):?><img src="<?=$img['src']?>" alt="<?=htmlspecialcharsbx($item['~NAME'])?>"><?endif;?>
	</span>
</a>
