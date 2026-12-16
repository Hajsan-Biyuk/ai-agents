<?
// Sheer 16.12.2026: сюда ведут формы Аспро (form.result.new popup/inline → /thanks/index.php через 2 с).
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
$APPLICATION->SetPageProperty("title", "Спасибо за заявку — Город Дверей");
$APPLICATION->SetPageProperty("robots", "noindex, nofollow");
$APPLICATION->SetTitle("Спасибо за заявку!");?><style>
.gd-thanks{max-width:640px;margin:16px auto 48px;padding:48px 32px;text-align:center;border:1px solid rgba(0,0,0,.08);border-radius:12px}
.gd-thanks__icon{display:inline-flex;align-items:center;justify-content:center;width:72px;height:72px;margin-bottom:24px;border-radius:50%;background:var(--theme-base-color,#104475)}
.gd-thanks__title{margin:0 0 12px;font-size:24px;line-height:1.3;font-weight:600}
.gd-thanks__text{margin:0 0 32px;font-size:16px;line-height:1.6;opacity:.75}
.gd-thanks__btns{display:flex;flex-wrap:wrap;gap:12px;justify-content:center}
@media (max-width:600px){.gd-thanks{padding:32px 16px}.gd-thanks__btns .btn{width:100%}}
</style>
<div class="gd-thanks">
	<div class="gd-thanks__icon" aria-hidden="true">
		<svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
	</div>
	<p class="gd-thanks__title">Заявка отправлена</p>
	<p class="gd-thanks__text">Менеджер «Города Дверей» свяжется с вами в ближайшее рабочее время, ответит на вопросы и поможет подобрать двери.</p>
	<div class="gd-thanks__btns">
		<a href="<?=SITE_DIR?>" class="btn btn-lg btn-default">На главную</a>
		<a href="<?=SITE_DIR?>catalog/" class="btn btn-lg btn-transparent-border">Перейти в каталог</a>
	</div>
</div><?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>
