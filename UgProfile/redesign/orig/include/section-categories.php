<section class="categories">
	<div class="container">

		<div class="categories__head">
			<?$APPLICATION->IncludeFile(SITE_DIR."include/section-categories-desc.php", [], ["MODE" => "php"]);?>
		</div>
<h2 class="title-section">Металлопрофиль и металлопрокат от производителя</h2>
		<?/*?>
		<a href="#" class="new-item">
			<span class="row align-items-center">
				<span class="col-lg-4">
					<span class="new-item__head">новинка</span>
				</span>
				<span class="col-lg-4">
					<span class="new-item__title">Металлочерепица «Кредо»</span>
				</span>
				<span class="col-lg-4">
					<span class="new-item__image">
						<img src="<?php echo SITE_TEMPLATE_PATH ?>/img/new_item1.png" alt="alt">
					</span>
				</span>
			</span>
		</a>
		<?*/?>
		<div class="row row_main">
			<?
				CModule::IncludeModule("iblock");
				$section_list = CIBlockSection::GetList(["sort" => "ASC"], ['IBLOCK_ID' => CATALOG, 'GLOBAL_ACTIVE' => 'Y', 'ACTIVE' => 'Y', 'SECTION_ID' => 0], false, []);
				while($section = $section_list->GetNext()){
			?>
			<div class="col-lg-4 col-6">
				<a href="<?=$section['SECTION_PAGE_URL']?>" class="item-category" title="<?=$section['NAME']?> от производителя в Ростове-на-Дону">
					<span class="item-category__title"><?=$section['NAME']?></span>
					<span class="item-category__image">
						<img src="<?=CFile::GetPath($section['PICTURE'])?>" alt="купить <?=$section['NAME']?> ростов на дону" title="<?=$section['NAME']?>">
					</span>
					<i class="far fa-long-arrow-right"></i>
				</a>
			</div>
			<? } ?>
		</div>
	</div>
</section>