<?php
/** Мобильная корзина на /personal/cart/ (макет, экран 4); подключается из header.php, штатная корзина на телефоне скрыта. */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
?>
<div class="m-cart m-only">
	<a class="m-back" href="/catalog/"><?=pksMobIcon('back')?>Продолжить покупки</a>
	<div class="m-cart__h" role="heading" aria-level="1">Корзина</div>
	<div id="m-cart"><?php include __DIR__ . '/cart.php'; ?></div>
</div>
