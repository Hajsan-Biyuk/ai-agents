<h1 class="billbord-page__title">Удобная доставка и гибкие способы оплаты</h1>
<div class="billbord-page__descr">Мы доставляем по Краснодарскому краю, Крыму и ДНР</div>
<div class="billbord-page__content">
	<a href="#modal-delivery-cost" class="btn-main fancybox">Узнать стоимость доставки</a>
</div>
<div id="modal-delivery-cost" class="modal-block" style="display:none;">
	<div class="modal-wrap">
		<?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/forms/delivery-cost.php"], false, ['HIDE_ICONS' => 'Y']);?>
	</div>
</div>