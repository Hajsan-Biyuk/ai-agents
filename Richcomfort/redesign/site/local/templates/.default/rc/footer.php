<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}
// Подвал редизайна (вместо footer_1 Аспро). Служебная часть Аспро (счётчики, окно cookie,
// корзина, поиск, авторизация) подключается ниже тем же файлом, что и у Аспро.
require_once __DIR__ . "/lib.php";
global $APPLICATION;
$rcPhones = rc_phones();
$rcMenu = function ($type) use ($APPLICATION) {
    $APPLICATION->IncludeComponent(
        "bitrix:menu",
        "rc_footer",
        [
            "ROOT_MENU_TYPE" => $type,
            "CHILD_MENU_TYPE" => "left",
            "MAX_LEVEL" => "2",
            "USE_EXT" => "Y",
            "DELAY" => "N",
            "ALLOW_MULTI_SELECT" => "N",
            "MENU_CACHE_TYPE" => "A",
            "MENU_CACHE_TIME" => "3600000",
            "MENU_CACHE_USE_GROUPS" => "N",
            "MENU_CACHE_GET_VARS" => [],
        ],
        false,
        ["HIDE_ICONS" => "Y"],
    );
};
?>
<footer class="rc-footer" id="rc-footer">
    <div class="rc-wrap">
        <?php if (\Bitrix\Main\ModuleManager::isModuleInstalled("subscribe")): ?>
        <div class="rc-subscribe">
            <div class="rc-subscribe__icon"><?= rc_icon("send") ?></div>
            <div class="rc-subscribe__title"><?php rc_inc("include/footer/left_subscribe_text.php"); ?></div>
            <div class="rc-subscribe__text">Узнавайте первыми о&nbsp;новых коллекциях, специальных предложениях и&nbsp;скидках</div>
            <?php \Bitrix\Main\Page\Frame::getInstance()->startDynamicWithID("rc-subscribe"); ?>
            <form class="rc-subscribe__form" action="<?= SITE_DIR ?>cabinet/subscribe/" method="post">
                <?= bitrix_sessid_post() ?>
                <input type="hidden" name="RUB_ID[]" value="1">
                <input type="hidden" name="FORMAT" value="html">
                <input type="hidden" name="PostAction" value="Add">
                <input type="hidden" name="ID" value="">
                <div class="rc-subscribe__row">
                    <input class="rc-input" type="email" name="EMAIL" placeholder="Ваша почта" required maxlength="255" aria-label="Ваша почта" autocomplete="email">
                    <button class="rc-btn" type="submit" name="Save" value="Y">Подписаться</button>
                </div>
                <label class="rc-check">
                    <input type="checkbox" name="rc_subscribe_consent" value="Y" required>
                    <span class="rc-check__box"></span>
                    <span class="rc-check__text"><?php rc_inc("include/licenses_text.php"); ?></span>
                </label>
                <?php // подписка = рекламная рассылка — отдельное согласие (38-ФЗ ст. 18), без галочки по умолчанию ?>
                <label class="rc-check">
                    <input type="checkbox" name="rc_subscribe_ads" value="Y" required>
                    <span class="rc-check__box"></span>
                    <span class="rc-check__text"><?php rc_inc("include/rc_subscribe_ads.php"); ?></span>
                </label>
            </form>
            <?php \Bitrix\Main\Page\Frame::getInstance()->finishDynamicWithID("rc-subscribe", ""); ?>
        </div>
        <?php endif; ?>

        <div class="rc-footer__main">
            <div class="rc-footer__col"><?php $rcMenu("bottom1"); ?></div>
            <div class="rc-footer__col"><?php $rcMenu("bottom2"); ?></div>
            <div class="rc-footer__col rc-footer__col--links"><?php $rcMenu("bottom3"); ?><?php $rcMenu("bottom4"); ?></div>
            <div class="rc-footer__col rc-footer__contacts">
                <?php if ($rcPhones): ?>
                <div class="rc-fcontact">
                    <div class="rc-fcontact__label">Телефон</div>
                    <?php foreach ($rcPhones as $p): ?>
                        <a class="rc-fcontact__value" href="<?= rc_h($p["href"]) ?>"><?= rc_h($p["text"]) ?></a>
                    <?php endforeach; ?>
                    <?= rc_form_btn(155, "callback", "Заказать звонок", "rc-fcontact__link") ?>
                </div>
                <?php endif; ?>
                <div class="rc-fcontact">
                    <div class="rc-fcontact__label">Email</div>
                    <div class="rc-fcontact__value"><?php rc_inc("include/contacts-site-email.php"); ?></div>
                </div>
                <div class="rc-fcontact">
                    <div class="rc-fcontact__label">Адрес</div>
                    <div class="rc-fcontact__value"><?php rc_inc("include/contacts-site-address.php"); ?></div>
                </div>
                <div class="rc-fcontact">
                    <div class="rc-fcontact__label">Режим работы</div>
                    <div class="rc-fcontact__value"><?php rc_inc("include/header-schedule.php"); ?></div>
                </div>
                <?= rc_socials_html("rc-footer__soc") ?>
            </div>
        </div>

        <div class="rc-footer__bottom">
            <div class="rc-footer__copy"><?php rc_inc("include/footer/copy.php"); ?></div>
            <div class="rc-footer__legal"><?php rc_inc("include/footer/confidentiality.php"); ?><button class="rc-footer__cookie" type="button" data-rc-consent-open>Настройки cookie</button></div>
            <div class="rc-footer__dev">Сделано в&nbsp;<a href="https://sheer.ru/" target="_blank" rel="noopener">Sheer</a></div>
        </div>
    </div>
</footer>
