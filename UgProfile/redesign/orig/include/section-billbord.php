<section class="billbord">
	<?$APPLICATION->IncludeComponent(
		"bitrix:news.list", 
		"slider-billbord",
		array(
			"IBLOCK_ID" => "8",
			"NEWS_COUNT" => "99",
			"SORT_BY1" => "SORT",
			"SORT_ORDER1" => "ASC",
			"PROPERTY_CODE" => array("*"),
			"SET_TITLE" => "N",
			"SET_BROWSER_TITLE" => "N",
			"INCLUDE_IBLOCK_INTO_CHAIN" => "N",
			"CACHE_TYPE" => "A",
			"CACHE_TIME" => "7200",
		),
		false,
		array('HIDE_ICONS' => 'N')
	);?>
	<div class="container">
		<div class="row">
			<div class="col-lg-8">
				<div class="billbord__content">
					<?$APPLICATION->IncludeFile(SITE_DIR."include/section-billbord-desc-1.php", [], ["MODE" => "php"]);?>
				</div>
			</div>
			<div class="col-lg-4">
				<div class="billbord__info">
					<?$APPLICATION->IncludeFile(SITE_DIR."include/section-billbord-desc-2.php", [], ["MODE" => "php"]);?>
				</div>
			</div>
		</div>
	</div>
</section>
