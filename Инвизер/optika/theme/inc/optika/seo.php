<?php
/**
 * Оптика: разметка товара, хлебные крошки и переменная размера для Yoast.
 *
 * @package maintheme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* %%optika_size%% в шаблоне описания карточки оправы: 50–19–145. */
add_action( 'wpseo_register_extra_replacements', 'optika_yoast_vars' );
function optika_yoast_vars() {
	wpseo_register_var_replacement( '%%optika_size%%', 'optika_yoast_size', 'advanced', 'Размер оправы: 50–19–145' );
}
function optika_yoast_size( $name, $args ) {
	$id = isset( $args->ID ) ? (int) $args->ID : 0;
	return $id && 'optika_frame' === get_post_type( $id ) ? optika_frame_size( optika_frame( $id ) ) : '';
}

/* BreadcrumbList уже есть в вёрстке раздела, второй от Yoast не нужен. */
add_filter( 'wpseo_schema_needs_breadcrumb', 'optika_yoast_no_breadcrumb' );
function optika_yoast_no_breadcrumb( $needed ) {
	return optika_is_section() ? false : $needed;
}
add_filter( 'wpseo_schema_webpage', 'optika_yoast_webpage' );
function optika_yoast_webpage( $data ) {
	if ( optika_is_section() ) {
		unset( $data['breadcrumb'] );
	}
	return $data;
}

/* Разметка Product в карточках. */
add_action( 'wp_head', 'optika_product_schema' );
function optika_product_schema() {
	if ( ! is_singular( array( 'optika_frame', 'optika_lens' ) ) ) {
		return;
	}
	$id    = get_queried_object_id();
	$frame = is_singular( 'optika_frame' );
	$item  = $frame ? optika_frame( $id ) : optika_lens( $id );
	$ids   = $frame ? array_column( $item['colors'], 'front' ) : $item['photos'];
	$offer = array(
		'@type'         => 'Offer',
		'url'           => $item['url'],
		'price'         => $item['price'],
		'priceCurrency' => 'RUB',
		'availability'  => 'https://schema.org/InStock',
	);
	if ( ! empty( $item['from'] ) ) {
		$offer['@type']    = 'AggregateOffer';
		$offer['lowPrice'] = $item['price'];
		unset( $offer['price'] );
	}
	$data = array(
		'@context'    => 'https://schema.org',
		'@type'       => 'Product',
		'name'        => $item['title'],
		'sku'         => $item['sku'],
		'image'       => array_values( array_filter( array_map( 'wp_get_attachment_url', $ids ) ) ),
		'description' => trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( get_field( $frame ? 'frame_desc' : 'lens_desc', $id ) ) ) ),
		'brand'       => $item['brand'] ? array(
			'@type' => 'Brand',
			'name'  => $item['brand'],
		) : '',
		'offers'      => $offer,
	);
	echo '<script type="application/ld+json">' . wp_json_encode( array_filter( $data ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . '</script>' . "\n";
}
