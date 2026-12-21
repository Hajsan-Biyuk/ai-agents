<?php
// Sheer 21.12.2026: страница «Спасибо» — сюда app.js переводит после успешной отправки формы .js-form (send-form)
require $_SERVER["DOCUMENT_ROOT"] . "/bitrix/header.php";
$APPLICATION->SetTitle("Спасибо");
$APPLICATION->SetPageProperty("title", "Спасибо — Красников Wine");
$APPLICATION->SetPageProperty("robots", "noindex, nofollow");
$isReview = isset($_GET["form"]) && $_GET["form"] === "reviews";
?>
<div class="article kw-thanks">
	<div class="container">
		<h1 class="title-section">Спасибо!</h1>
		<div class="store-block">
			<?php if ($isReview): ?>
				<div class="item-store__title">Ваш отзыв отправлен</div>
				<p>Спасибо, что делитесь впечатлениями, — мы обязательно его прочитаем.</p>
			<?php else: ?>
				<div class="item-store__title">Ваша заявка отправлена</div>
				<p>Мы свяжемся с Вами в ближайшее время. Если вопрос срочный, позвоните в <a href="/stores/">ближайший магазин</a>.</p>
			<?php endif; ?>
		</div>
		<div class="kw-thanks__btns">
			<a href="/" class="btn-main" id="kw-thanks-back">На главную</a>
			<a href="/catalog/" class="btn-main btn-main_transparent">Перейти в каталог</a>
		</div>
	</div>
</div>
<script>
	// пришли с формы на сайте — кнопка возвращает на ту же страницу
	(function () {
		var r = document.referrer, a = document.getElementById("kw-thanks-back");
		if (r && r.indexOf(location.origin + "/") === 0 && r.indexOf("/spasibo/") === -1) {
			a.href = r;
			a.textContent = "Вернуться назад";
		}
	})();
</script>
<?php require $_SERVER["DOCUMENT_ROOT"] . "/bitrix/footer.php"; ?>
