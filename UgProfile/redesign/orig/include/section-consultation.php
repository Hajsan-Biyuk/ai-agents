<section class="consultation">
	<div class="container">
		<div class="consultation__main">
			<div class="row">
				<div class="col-lg-8">
					<div class="consultation__content">
						<?$APPLICATION->IncludeFile(SITE_DIR."include/section-consultation-desc.php", [], ["MODE" => "php"]);?>
					</div>
				</div>
				<div class="col-lg-4">
					<div class="form-page">
						<?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/forms/consultation.php"], false, ['HIDE_ICONS' => 'Y']);?>
					</div>
				</div>
			</div>
		</div>
	</div>
</section>