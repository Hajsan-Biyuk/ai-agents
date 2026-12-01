<section class="page-about">
	<div class="container">
		<div class="row">
			<div class="col-lg-1">
				<div class="logo-about">
					<img src="<?=TMPL_URL?>/img/logo_about.svg" alt="alt">
				</div>
			</div>
			<div class="col-lg-7">
				<h2 class="title-middle"><?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/about-article-title-home.php"], false, ['HIDE_ICONS' => 'N']);?></h2>
				<div class="text-about">
					<?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/about-article-desc-home.php"], false, ['HIDE_ICONS' => 'N']);?>
				</div>
			</div>
			<div class="col-lg-4">
				<div class="image-page">
					<?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/about-article-img.php"], false, ['HIDE_ICONS' => 'N']);?>
				</div>
			</div>
		</div>
	</div>
</section>