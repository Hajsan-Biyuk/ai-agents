<?
// Sheer 16.12.2026: сюда ведут формы Аспро (form.result.new popup/inline → /thanks/index.php через 2 с)
// и заказы: корзина и «1 клик» → /thanks/?order=<номер>, состав заказа — GdThanks::view (local/php_interface/gd_thanks.php).
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
$gdOrder = isset($_GET["order"]) && is_string($_GET["order"]) && class_exists("GdThanks") ? GdThanks::view($_GET["order"]) : null;
$APPLICATION->SetPageProperty("title", ($gdOrder ? "Спасибо за заказ" : "Спасибо за заявку")." — Город Дверей");
$APPLICATION->SetPageProperty("robots", "noindex, nofollow");
$APPLICATION->SetTitle($gdOrder ? "Спасибо за заказ!" : "Спасибо за заявку!");?><style>
.gd-thanks{max-width:640px;margin:16px auto 48px;padding:48px 32px;text-align:center;border:1px solid rgba(0,0,0,.08);border-radius:12px}
.gd-thanks__icon{display:inline-flex;align-items:center;justify-content:center;width:72px;height:72px;margin-bottom:24px;border-radius:50%;background:var(--theme-base-color,#104475)}
.gd-thanks__title{margin:0 0 12px;font-size:24px;line-height:1.3;font-weight:600}
.gd-thanks__text{margin:0 0 32px;font-size:16px;line-height:1.6;opacity:.75}
.gd-thanks__btns{display:flex;flex-wrap:wrap;gap:12px;justify-content:center}
.gd-thanks__order{margin:0 0 32px;padding:20px 24px;text-align:left;border-radius:8px;background:rgba(0,0,0,.03);font-size:15px;line-height:1.5}
.gd-thanks__order-head{margin-bottom:12px;font-weight:600}
.gd-thanks__items{margin:0 0 12px;padding:0;list-style:none}
.gd-thanks__items li{display:flex;gap:12px;padding:8px 0;border-bottom:1px solid rgba(0,0,0,.08)}
.gd-thanks__items li:before{display:none}
.gd-thanks__item-name{flex:1}
.gd-thanks__item-qty{white-space:nowrap;opacity:.6}
.gd-thanks__item-sum{white-space:nowrap;font-weight:500}
.gd-thanks__row{display:flex;gap:12px;justify-content:space-between;padding:4px 0}
.gd-thanks__row span:first-child{opacity:.6}
.gd-thanks__row span:last-child{text-align:right}
.gd-thanks__row--total{margin-top:8px;font-size:18px;font-weight:600}
.gd-thanks__row--total span:first-child{opacity:1}
.gd-thanks__bill{margin-top:16px}
@media (max-width:600px){.gd-thanks{padding:32px 16px}.gd-thanks__btns .btn{width:100%}.gd-thanks__order{padding:16px}.gd-thanks__items li{flex-wrap:wrap}.gd-thanks__item-name{flex-basis:100%}}
</style>
<div class="gd-thanks">
	<div class="gd-thanks__icon" aria-hidden="true">
		<svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
	</div>
<?if ($gdOrder):?>
	<p class="gd-thanks__title">Заказ №<?=htmlspecialcharsbx($gdOrder["number"])?> оформлен</p>
	<p class="gd-thanks__text">Менеджер «Города Дверей» свяжется с вами в ближайшее рабочее время, чтобы подтвердить заказ, сроки и доставку.</p>
	<div class="gd-thanks__order">
		<div class="gd-thanks__order-head">Заказ №<?=htmlspecialcharsbx($gdOrder["number"])?> от <?=htmlspecialcharsbx($gdOrder["date"])?></div>
		<ul class="gd-thanks__items">
<?foreach ($gdOrder["items"] as $gdItem):?>
			<li>
				<span class="gd-thanks__item-name"><?if ($gdItem["url"] !== ""):?><a href="<?=htmlspecialcharsbx($gdItem["url"])?>"><?=htmlspecialcharsbx($gdItem["name"])?></a><?else:?><?=htmlspecialcharsbx($gdItem["name"])?><?endif?></span>
				<span class="gd-thanks__item-qty"><?=htmlspecialcharsbx(trim($gdItem["qty"]." ".$gdItem["measure"]))?></span>
				<span class="gd-thanks__item-sum"><?=$gdItem["sum"]?></span>
			</li>
<?endforeach?>
		</ul>
<?if ($gdOrder["delivery"] !== ""):?>
		<div class="gd-thanks__row"><span>Доставка</span><span><?=$gdOrder["delivery"]?></span></div>
<?endif?>
<?if ($gdOrder["payment"] !== ""):?>
		<div class="gd-thanks__row"><span>Оплата</span><span><?=htmlspecialcharsbx($gdOrder["payment"])?></span></div>
<?endif?>
		<div class="gd-thanks__row gd-thanks__row--total"><span>Итого</span><span><?=$gdOrder["total"]?></span></div>
<?if ($gdOrder["billUrl"] !== ""):?>
		<div class="gd-thanks__bill"><a href="<?=htmlspecialcharsbx($gdOrder["billUrl"])?>" class="btn btn-default" target="_blank" rel="noopener">Счёт на оплату</a></div>
<?endif?>
	</div>
<?else:?>
	<p class="gd-thanks__title">Заявка отправлена</p>
	<p class="gd-thanks__text">Менеджер «Города Дверей» свяжется с вами в ближайшее рабочее время, ответит на вопросы и поможет подобрать двери.</p>
<?endif?>
	<div class="gd-thanks__btns">
		<a href="<?=SITE_DIR?>" class="btn btn-lg btn-default">На главную</a>
		<a href="<?=SITE_DIR?>catalog/" class="btn btn-lg btn-transparent-border">Перейти в каталог</a>
	</div>
</div><?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>
