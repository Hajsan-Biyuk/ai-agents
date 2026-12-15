<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}
// Главное меню редизайна: пункты .top.menu + подпункты из .left.menu (2 уровня).
if (empty($arResult)) {
    return;
}
require_once $_SERVER["DOCUMENT_ROOT"] . "/local/templates/.default/rc/lib.php";

$tree = [];
foreach ($arResult as $item) {
    if ((int) $item["DEPTH_LEVEL"] === 1) {
        $item["CHILDREN"] = [];
        $tree[] = $item;
    } elseif ((int) $item["DEPTH_LEVEL"] === 2 && $tree) {
        // только разделы верхнего уровня, как в подвале Аспро
        $tree[count($tree) - 1]["CHILDREN"][] = $item;
    }
}
?>
<ul class="rc-menu">
    <?php foreach ($tree as $i => $item):
        $hasSub = !empty($item["CHILDREN"]); ?>
        <li class="rc-menu__item<?= $hasSub ? " rc-menu__item--sub" : "" ?><?= $item["SELECTED"] ? " is-active" : "" ?>">
            <a class="rc-menu__link" href="<?= rc_h($item["LINK"]) ?>"><?= rc_h($item["TEXT"]) ?></a>
            <?php if ($hasSub): ?>
                <button class="rc-menu__toggle" type="button" aria-label="Подменю: <?= rc_h($item["TEXT"]) ?>" aria-expanded="false"><?= rc_icon("chevron") ?></button>
                <ul class="rc-menu__drop">
                    <?php foreach ($item["CHILDREN"] as $child): ?>
                        <li><a class="rc-menu__sublink<?= $child["SELECTED"] ? " is-active" : "" ?>" href="<?= rc_h($child["LINK"]) ?>"><?= rc_h($child["TEXT"]) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </li>
    <?php
    endforeach; ?>
</ul>
