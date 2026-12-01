<?if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED!==true) die();?>
<? if(!isset($_SESSION['followers']) || !is_array($_SESSION['followers'])) $_SESSION['followers'] = []; ?>
<div class="header-search">
	<div class="header-search__form">
		<form action="/catalog/">
			<input name="q" type="text" placeholder="Поиск" required="required">
			<button class="btn-search"><img src="<?=TMPL_URL?>/img/search.svg" alt="alt"></button>
		</form>
	</div>
	<div class="open-search"><img src="<?=TMPL_URL?>/img/search.svg" alt="alt"></div>
</div>
<a href="#modal-callback" class="btn-header fancybox">
	<img src="<?=TMPL_URL?>/img/tel.svg" alt="alt">
</a>
<a href="/personal/cart/" class="btn-header btn-header_basket">
	<span class="header_basket-count"><?=$arResult['NUM_PRODUCTS_ALL']?></span>
	<img src="<?=TMPL_URL?>/img/cart.svg" alt="alt">
</a>