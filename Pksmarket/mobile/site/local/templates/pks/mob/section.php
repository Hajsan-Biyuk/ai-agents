<?php
/** Верх раздела каталога на телефоне (макет, экран 2): подразделы, фильтр, сортировка. Подключается из section_horizontal.php после H1. */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
/** @var array $arCurSection */

$mCur = (int)($arCurSection['ID'] ?? 0);
$mList = static function (int $parent): array {
	$out = [];
	$rs = CIBlockSection::GetList(['SORT' => 'ASC'], ['IBLOCK_ID' => CATALOG, 'GLOBAL_ACTIVE' => 'Y', 'ACTIVE' => 'Y', 'SECTION_ID' => $parent], false, ['ID', 'NAME', 'SECTION_PAGE_URL']);
	while ($s = $rs->GetNext()) {
		if ((int)CIBlockElement::GetList([], ['IBLOCK_ID' => CATALOG, 'SECTION_ID' => $s['ID'], 'INCLUDE_SUBSECTIONS' => 'Y', 'ACTIVE' => 'Y'], []) > 0) $out[] = $s;
	}
	return $out;
};
// Подразделы; в конечном разделе — соседние, «Все» ведёт в родительский
$mChips = $mCur ? $mList($mCur) : [];
$mAll = '';
if (!$mChips && $mCur) {
	$mSelf = CIBlockSection::GetList([], ['IBLOCK_ID' => CATALOG, 'ID' => $mCur], false, ['ID', 'IBLOCK_SECTION_ID'])->Fetch();
	if (!empty($mSelf['IBLOCK_SECTION_ID'])) {
		$mParent = CIBlockSection::GetList([], ['IBLOCK_ID' => CATALOG, 'ID' => $mSelf['IBLOCK_SECTION_ID']], false, ['ID', 'SECTION_PAGE_URL'])->GetNext();
		$mAll = (string)($mParent['SECTION_PAGE_URL'] ?? '');
		$mChips = $mList((int)$mSelf['IBLOCK_SECTION_ID']);
	}
}
$mSort = ($_GET['pks_sort'] ?? '') === 'price' ? 'price' : 'popular';
?>
<div class="m-sec m-only">
	<?php if ($mChips) { ?>
	<div class="m-chips">
		<?php if ($mAll === '') { ?><span class="is-on">Все</span><?php } else { ?><a href="<?=$mAll?>">Все</a><?php } ?>
		<?php foreach ($mChips as $s) { ?><a href="<?=$s['SECTION_PAGE_URL']?>"<?=(int)$s['ID'] === $mCur ? ' class="is-on" aria-current="page"' : ''?>><?=trim(preg_replace('/\s*\([^)]*\)/u', '', $s['NAME']))?></a><?php } ?>
	</div>
	<?php } ?>
	<div class="m-tools">
		<button type="button" class="m-btn m-btn--line" data-m-filter><?=pksMobIcon('filter')?>Фильтры</button>
		<label class="m-btn m-btn--line"><?=pksMobIcon('sort')?>Сортировка
			<select data-m-sort aria-label="Сортировка">
				<option value="<?=htmlspecialcharsbx($APPLICATION->GetCurPageParam('pks_sort=popular', ['pks_sort', 'PAGEN_1', 'pks_m']))?>"<?=$mSort === 'popular' ? ' selected' : ''?>>По популярности</option>
				<option value="<?=htmlspecialcharsbx($APPLICATION->GetCurPageParam('pks_sort=price', ['pks_sort', 'PAGEN_1', 'pks_m']))?>"<?=$mSort === 'price' ? ' selected' : ''?>>Сначала дешёвые</option>
			</select>
		</label>
	</div>
</div>
