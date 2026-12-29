<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}
// Шапка редизайна (вместо шапок Аспро: обычной, фиксированной и мобильной).
require_once __DIR__ . "/lib.php";
global $APPLICATION;
$rcPhones = rc_phones();
$rcLogo = rc_logo();
$rcEmail = trim(
    strip_tags(
        (string) @file_get_contents(
            $_SERVER["DOCUMENT_ROOT"] . SITE_DIR . "include/contacts-site-email.php",
        ),
    ),
);
// адрес в шапке в две строки, как в макете: перенос после города
$rcAddr = trim(
    html_entity_decode(
        strip_tags(
            (string) @file_get_contents(
                $_SERVER["DOCUMENT_ROOT"] . SITE_DIR . "include/contacts-site-address.php",
            ),
        ),
    ),
);
// объявление над шапкой до 10.01.2027 18:00, потом не выводится (блок можно удалить)
$rcTickEnd = strtotime("2027-01-10T18:00:00+03:00");
if (time() < $rcTickEnd) {
    echo rc_ticker("Режим работы в праздничные дни: с 11:00 до 18:00", "top", $rcTickEnd);
}
?>
<header class="rc-header" id="rc-header">
    <div class="rc-wrap rc-header__inner">
        <div class="rc-header__brand">
            <a class="rc-header__logo" href="<?= SITE_DIR ?>" aria-label="Rich Comfort — на главную">
                <?php if ($rcLogo): ?><img src="<?= rc_h($rcLogo) ?>" alt="Rich Comfort" width="135" height="56"><?php else: ?>Rich Comfort<?php endif; ?>
            </a>
            <?php if ($rcAddr !== ""): ?><div class="rc-header__addr"><?= preg_replace("/,\\s+/u", ",<br>", rc_h($rcAddr), 1) ?></div><?php endif; ?>
        </div>

        <nav class="rc-nav" id="rc-nav" aria-label="Главное меню">
            <?php $APPLICATION->IncludeComponent(
                "bitrix:menu",
                "rc_top",
                [
                    "ROOT_MENU_TYPE" => "top",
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
            ); ?>
            <div class="rc-nav__extra">
                <?php foreach ($rcPhones as $p): ?>
                    <a class="rc-nav__phone" href="<?= rc_h($p["href"]) ?>"><?= rc_h($p["nice"]) ?></a>
                <?php endforeach; ?>
                <?= rc_socials_html("rc-nav__soc") ?>
                <?= rc_form_btn(155, "callback", "Подать заявку", "rc-btn rc-btn--block") ?>
            </div>
        </nav>

        <div class="rc-header__right">
            <?= rc_socials_html("rc-header__soc") ?>
            <?php if ($rcPhones): ?>
                <a class="rc-header__phone" href="<?= rc_h($rcPhones[0]["href"]) ?>"><?= rc_icon("phone") ?><span><?= rc_h($rcPhones[0]["nice"]) ?></span></a>
            <?php endif; ?>
            <?= rc_form_btn(155, "callback", "Подать заявку", "rc-btn rc-btn--sm rc-header__cta") ?>
            <button class="rc-burger" type="button" aria-label="Открыть меню" aria-controls="rc-nav" aria-expanded="false"><span></span></button>
        </div>
    </div>
</header>

<div class="rc-side" aria-label="Быстрая связь">
    <a class="rc-side__item" href="<?= SITE_DIR ?>cart/" title="Корзина" aria-label="Корзина" data-rc-cart><?= rc_icon("bag") ?><span class="rc-side__count" hidden></span></a>
    <?php if ($rcPhones): ?>
        <a class="rc-side__item" href="<?= rc_h($rcPhones[0]["href"]) ?>" title="Позвонить" aria-label="Позвонить"><?= rc_icon("phone") ?></a>
    <?php endif; ?>
    <?= rc_form_btn(154, "question", rc_icon("chat"), "rc-side__item", 'title="Задать вопрос" aria-label="Задать вопрос"') ?>
    <?php if ($rcEmail !== ""): ?>
        <a class="rc-side__item" href="mailto:<?= rc_h($rcEmail) ?>" title="Написать на почту" aria-label="Написать на почту"><?= rc_icon("mail") ?></a>
    <?php endif; ?>
</div>
