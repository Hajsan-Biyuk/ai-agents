<?php
/**
 * Раздел «Оптика»: витрина оправ и линз без корзины и оплаты.
 * Заявки уходят менеджеру через Contact Form 7, товары и тексты — в админке (ACF).
 *
 * @package maintheme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/optika/catalog.php';
require_once __DIR__ . '/optika/cpt.php';
require_once __DIR__ . '/optika/source.php';
require_once __DIR__ . '/optika/forms.php';
require_once __DIR__ . '/optika/seo.php';

/** Страница раздела: одна из трёх страниц или карточка товара. */
function optika_is_section() {
	return is_page_template( array( 'page-optika.php', 'page-opravy.php', 'page-linzy.php' ) ) || is_singular( array( 'optika_frame', 'optika_lens' ) );
}

add_action( 'wp_enqueue_scripts', 'optika_assets' );
function optika_assets() {
	$dir = get_template_directory();
	$uri = get_template_directory_uri();

	// Источник визита запоминаем на всём сайте: на страницу заявки посетитель приходит уже изнутри.
	wp_enqueue_script( 'optika-source', $uri . '/js/source.js', array(), filemtime( $dir . '/js/source.js' ), false );

	if ( optika_is_section() ) {
		wp_enqueue_style( 'optika', $uri . '/css/optika.css', array(), filemtime( $dir . '/css/optika.css' ) );
		wp_enqueue_script( 'optika', $uri . '/js/optika.js', array(), filemtime( $dir . '/js/optika.js' ), true );
	}
}

/* Clearfy отвечает браузерам и поисковикам «страница не менялась» по дате самой страницы. Список товаров меняется
   вместе с товарами, поэтому в разделе этот ответ отключён: иначе новую оправу увидели бы не сразу. */
add_filter( 'clearfy_prevent_set_last_modified_headers', 'optika_no_last_modified' );
function optika_no_last_modified( $prevent ) {
	return $prevent || optika_is_section();
}
