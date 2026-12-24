<?
CModule::IncludeModule("iblock");
$section_list = CIBlockSection::GetList(array("UF_SORT" => "ASC"), array('IBLOCK_ID' => CATALOG, 'ACTIVE' => 'Y', 'SECTION_ID' => 0, 'UF_SHOW_MAIN' => true), false, array("ID", "NAME", "CODE", "SECTION_PAGE_URL", "PICTURE", 'UF_*'));
?>
<div class="grid-categories">
<?
	while($section = $section_list->GetNext()){
?>
	<a href="<?=$section['SECTION_PAGE_URL']?>" class="item-category">
		<span class="item-category__image">
			<img src="<?=CFile::GetPath($section['PICTURE'])?>" alt="<?=htmlspecialcharsbx((string)($section["~NAME"] ?? $section["NAME"] ?? ""))?>">
		</span>
		<span class="item-category__title"><?=$section['NAME']?></span>
	</a>
<? } ?>
</div>
<div class="bottom-link">
	<a href="/catalog/" class="link-page">
		<span class="link-page__text">смотреть все</span>
		<span class="link-page__arrow"><img src="<?=TMPL_URL?>/img/arrow.svg" alt=""></span>
	</a>
</div>