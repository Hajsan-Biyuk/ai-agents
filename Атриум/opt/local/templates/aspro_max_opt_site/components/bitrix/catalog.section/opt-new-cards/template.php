<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
/** Блок NEW вверху раздела каталога (правки 27.11, п.14): товары, выбранные у раздела (UF_OPT_NEW_ITEMS), иначе последние добавленные.
 * Карточка как у розницы: плашка скидки, отложить, фото, название, старая/новая цена, «В корзину» (разметка Аспро — корзину обрабатывает тема). */
$this->setFrameMode(true);
if (empty($arResult['ITEMS'])) return;
$elementEdit = CIBlock::GetArrayByID($arParams['IBLOCK_ID'], 'ELEMENT_EDIT');?>
<div class="opt-new opt-new--cards">
	<div class="opt-new__promo">
		<span class="opt-new__pic" aria-hidden="true">NEW</span>
		<span class="opt-new__badge">НОВИНКИ</span>
	</div>
	<div class="opt-new__track">
		<button type="button" class="opt-new__nav opt-new__nav--prev" aria-label="Назад">&lsaquo;</button>
		<div class="opt-new__cards">
			<?foreach ($arResult['ITEMS'] as $item):
				$this->AddEditAction($item['ID'], $item['EDIT_LINK'], $elementEdit);
				$id = (int)$item['ID'];
				$name = htmlspecialcharsbx($item['~NAME']);
				$price = $item['ITEM_PRICES'][$item['ITEM_PRICE_SELECTED']] ?? null;
				$ratio = (float)($item['ITEM_MEASURE_RATIOS'][$item['ITEM_MEASURE_RATIO_SELECTED']]['RATIO'] ?? 1) ?: 1; // шаг заказа: у плитки — площадь одной плитки
				$hasPrice = $price && (float)$price['PRICE'] > 0;
				$pic = $item['PREVIEW_PICTURE']['ID'] ?? ($item['DETAIL_PICTURE']['ID'] ?? 0);
				$img = $pic ? CFile::ResizeImageGet($pic, ['width' => 400, 'height' => 400], BX_RESIZE_IMAGE_PROPORTIONAL) : null;
				$unit = !empty($item['ITEM_MEASURE']['TITLE']) ? '/'.$item['ITEM_MEASURE']['TITLE'] : '';?>
				<div class="opt-new__card" id="<?=$this->GetEditAreaId($id)?>">
					<div class="opt-new__media">
						<a class="opt-new__img" href="<?=$item['DETAIL_PAGE_URL']?>" title="<?=$name?>">
							<?if(!empty($img['src'])):?><img class="lazy" src="<?=\Aspro\Functions\CAsproMax::showBlankImg($img['src'])?>" data-src="<?=$img['src']?>" alt="<?=$name?>"><?endif;?>
						</a>
						<?if($hasPrice && $price['PERCENT'] > 0):?><span class="opt-new__sale">-<?=round($price['PERCENT'])?>%</span><?endif;?>
						<?if($hasPrice):?>
							<span class="opt-new__wish wish_item to" title="Отложить" data-quantity="<?=$ratio?>" data-item="<?=$id?>" data-iblock="<?=(int)$item['IBLOCK_ID']?>"><svg width="18" height="16" viewBox="0 0 24 22" aria-hidden="true"><path d="M12 21s-8.5-5.3-10.6-10A5.6 5.6 0 0 1 12 4.6 5.6 5.6 0 0 1 22.6 11C20.5 15.7 12 21 12 21z" fill="none" stroke="currentColor" stroke-width="2"/></svg></span>
							<span class="opt-new__wish wish_item in added" title="В отложенных" style="display:none" data-quantity="<?=$ratio?>" data-item="<?=$id?>" data-iblock="<?=(int)$item['IBLOCK_ID']?>"><svg width="18" height="16" viewBox="0 0 24 22" aria-hidden="true"><path d="M12 21s-8.5-5.3-10.6-10A5.6 5.6 0 0 1 12 4.6 5.6 5.6 0 0 1 22.6 11C20.5 15.7 12 21 12 21z" fill="currentColor"/></svg></span>
						<?endif;?>
					</div>
					<a class="opt-new__name" href="<?=$item['DETAIL_PAGE_URL']?>"><?=$name?></a>
					<div class="opt-new__prices">
						<?if($hasPrice):?>
							<?if($price['BASE_PRICE'] > $price['PRICE']):?><span class="opt-new__old"><?=$price['PRINT_BASE_PRICE']?></span><?endif;?>
							<span class="opt-new__price"><?=$price['PRINT_PRICE'].$unit?></span>
						<?endif;?>
					</div>
					<div class="opt-new__buy">
						<?if($hasPrice):?>
							<span class="opt-new__btn to-cart btn btn-default transition_bg animate-load" data-value="<?=$price['PRICE']?>" data-currency="<?=$price['CURRENCY']?>" data-item="<?=$id?>" data-float_ratio="1" data-ratio="<?=$ratio?>" data-bakset_div="bx_basket_div_<?=$id?>" data-props="" data-part_props="Y" data-add_props="Y" data-empty_props="Y" data-offers="" data-iblockid="<?=(int)$item['IBLOCK_ID']?>" data-quantity="<?=$ratio?>"><span>В корзину</span></span>
							<a rel="nofollow" href="/basket/" class="opt-new__btn in-cart btn btn-default transition_bg" data-item="<?=$id?>" style="display:none"><span>В корзине</span></a>
						<?else:?>
							<a class="opt-new__btn btn btn-default" href="<?=$item['DETAIL_PAGE_URL']?>">Под заказ</a>
						<?endif;?>
					</div>
				</div>
			<?endforeach;?>
		</div>
		<button type="button" class="opt-new__nav opt-new__nav--next" aria-label="Вперёд">&rsaquo;</button>
	</div>
</div>
