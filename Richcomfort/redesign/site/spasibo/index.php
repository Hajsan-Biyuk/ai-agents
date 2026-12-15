<?php require $_SERVER["DOCUMENT_ROOT"] . "/bitrix/header.php";
// Сюда rc.js переводит после успешной отправки формы Аспро (?f=review — форма отзыва).
require_once $_SERVER["DOCUMENT_ROOT"] . "/local/templates/.default/rc/lib.php";
$rcReview = ($_GET["f"] ?? "") === "review";
$rcTitle = $rcReview ? "Спасибо за отзыв!" : "Спасибо за заявку!";
$APPLICATION->SetTitle($rcTitle);
$APPLICATION->SetPageProperty("title", rtrim($rcTitle, "!") . " — RichComfort");
$APPLICATION->SetPageProperty("robots", "noindex, nofollow");
$rcPhones = rc_phones();
?>
<section class="rc-thanks" style="--rc-img:url('<?= RC_DIR ?>/img/bg-form.webp')">
    <div class="rc-thanks__icon"><?= rc_icon("send") ?></div>
    <div class="rc-head__sub rc-head__sub--green"><?= $rcReview ? "Отзыв отправлен" : "Заявка отправлена" ?></div>
    <h1 class="rc-thanks__title"><?= rc_h($rcTitle) ?></h1>
    <?php if ($rcReview): ?>
        <p class="rc-thanks__text">Нам важно ваше мнение — мы обязательно его прочитаем.</p>
    <?php else: ?>
        <p class="rc-thanks__text">Мы получили ваше сообщение. Менеджер свяжется с&nbsp;вами в&nbsp;ближайшее время.</p>
        <?php if ($rcPhones): ?>
            <p class="rc-thanks__note">Если вопрос срочный, позвоните нам:</p>
            <div class="rc-thanks__phones">
                <?php foreach ($rcPhones as $p): ?>
                    <a href="<?= rc_h($p["href"]) ?>"><?= rc_h($p["text"]) ?></a>
                <?php endforeach; ?>
            </div>
            <div class="rc-thanks__hours"><?php rc_inc("include/header-schedule.php"); ?></div>
        <?php endif; ?>
    <?php endif; ?>
    <div class="rc-thanks__btns">
        <a class="rc-btn rc-btn--lg" href="<?= SITE_DIR ?>">На главную</a>
        <a class="rc-btn rc-btn--lg rc-btn--ghost" href="<?= SITE_DIR ?>product/">Перейти в каталог</a>
    </div>
</section>
<?php require $_SERVER["DOCUMENT_ROOT"] . "/bitrix/footer.php"; ?>
