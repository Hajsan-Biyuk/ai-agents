<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}
// Колонка меню в подвале: заголовок (1 уровень) и список подпунктов (2 уровень).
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
<?php foreach ($tree as $item): ?>
    <div class="rc-fmenu">
        <a class="rc-fmenu__title" href="<?= rc_h($item["LINK"]) ?>"><?= rc_h($item["TEXT"]) ?></a>
        <?php if (!empty($item["CHILDREN"])): ?>
            <ul class="rc-fmenu__list">
                <?php foreach ($item["CHILDREN"] as $child): ?>
                    <li><a href="<?= rc_h($child["LINK"]) ?>"><?= rc_h($child["TEXT"]) ?></a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
