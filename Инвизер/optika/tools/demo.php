<?php
/**
 * Картинки страниц и условные товары раздела «Оптика». Файлы .webp лежат в ~/.demo-img.
 *   wp eval-file demo.php pictures  — рисунки на страницу «Оптика» и в блок помощи
 *   wp eval-file demo.php goods     — 12 оправ и 8 линз из макета, ТОЛЬКО для теста
 *   wp eval-file demo.php remove    — удалить условные товары вместе с их фото
 *
 * @package maintheme
 */

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
$optika_admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID' ) );
wp_set_current_user( $optika_admins[0]->ID );

/** Картинка в медиатеку; второй раз не загружаем. */
function od_image( $name, $title, $demo ) {
	$have = get_posts( array( 'post_type' => 'attachment', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_optika_file', 'meta_value' => $name ) );
	if ( $have ) {
		return $have[0];
	}
	$tmp = wp_tempnam( $name );
	copy( ABSPATH . '.demo-img/' . $name . '.webp', $tmp );
	$id = media_handle_sideload( array( 'name' => $name . '.webp', 'tmp_name' => $tmp ), 0, $title );
	if ( is_wp_error( $id ) ) {
		exit( $name . ': ' . $id->get_error_message() . "\n" );
	}
	update_post_meta( $id, '_optika_file', $name );
	if ( $demo ) {
		update_post_meta( $id, '_optika_demo', 1 );
	}
	return $id;
}

function od_pictures() {
	$page = get_page_by_path( 'optika' )->ID;
	if ( ! get_field( 'opt_hero_images', $page ) ) {
		$ids = array();
		foreach ( range( 1, 4 ) as $i ) {
			$ids[] = od_image( "optika-banner-$i", 'Оптика: баннер', false );
		}
		update_field( 'field_opt_main_hero_images', $ids, $page );
	}
	foreach ( array( 'opt_sec_frames' => 'razdel-opravy', 'opt_sec_lenses' => 'razdel-linzy', 'opt_for_women' => 'plitka-women', 'opt_for_men' => 'plitka-men', 'opt_for_unisex' => 'plitka-unisex', 'opt_for_kids' => 'plitka-kids' ) as $key => $file ) {
		$now = get_field( $key, $page );
		if ( empty( $now['image'] ) ) {
			$now['image'] = od_image( 'optika-' . $file, 'Оптика: ' . $now['title'], false );
			update_field( 'field_opt_' . $key, $now, $page );
		}
	}
	if ( ! get_field( 'os_help_image', 'option' ) ) {
		update_field( 'field_opt_os_help_image', od_image( 'optika-pomoshch', 'Оптика: помощь с выбором', false ), 'option' );
	}
	echo "картинки страниц на месте\n";
}

function od_post( $type, $sku, $title ) {
	$have = get_posts( array( 'post_type' => $type, 'numberposts' => 1, 'post_status' => 'any', 'fields' => 'ids', 'meta_key' => '_optika_demo', 'meta_value' => $sku ) );
	$id   = $have ? $have[0] : wp_insert_post( array( 'post_type' => $type, 'post_status' => 'publish', 'post_title' => $title ) );
	update_post_meta( $id, '_optika_demo', $sku );
	return $id;
}

function od_term( $name, $tax ) {
	$term = get_term_by( 'name', $name, $tax );
	return $term ? $term->term_id : wp_insert_term( $name, $tax )['term_id'];
}

function od_goods() {
	$types = optika_types();
	$mats  = optika_materials();
	foreach ( od_frames() as $i => $f ) {
		list( $brand, $model, $price, $gender, $ages, $mm, $type, $material, $shape, $colors ) = $f;
		$n    = sprintf( '%02d', $i + 1 );
		$sku  = 'ПРИМЕР-' . sprintf( '%03d', $i + 1 );
		$name = "$brand $model";
		$id   = od_post( 'optika_frame', $sku, $name );
		$rows = array();
		foreach ( $colors as $c ) {
			$label  = optika_colors()[ $c ][0];
			$base   = "demo-oprava-$n-$c";
			$rows[] = array(
				'color' => $c,
				'hex'   => optika_colors()[ $c ][1],
				'front' => od_image( $base . '-speredi', "Условный товар: $name, $label", true ),
				'side'  => od_image( $base . '-sboku', "Условный товар: $name, $label, сбоку", true ),
				'face'  => 0 === $i ? od_image( $base . '-na-litse', "Условный товар: $name, $label, на лице", true ) : '',
			);
		}
		$desc = 0 === $i
			? '<p>Ободковая оправа из пластика, форма панто. Подходит и женщинам, и мужчинам.</p><p>Размер лучше проверить на примерке: оправа не должна давить на переносицу и сползать.</p>'
			: '<p>Условный товар из макета. Настоящее описание клиника добавит в админке.</p>';
		foreach ( array(
			'brand' => od_term( $brand, 'optika_brand' ), 'model' => $model, 'sku' => $sku, 'price' => $price, 'gender' => $gender, 'age' => $ages,
			'lens_width' => $mm[0], 'bridge' => $mm[1], 'temple' => $mm[2], 'type' => $type, 'shape' => od_term( $shape, 'optika_shape' ), 'material' => $material,
			'colors' => $rows, 'desc' => $desc, 'on_main' => in_array( $i + 1, array( 1, 3, 5, 8 ), true ) ? 1 : 0, 'order' => ( $i + 1 ) * 10,
		) as $key => $value ) {
			update_field( 'field_opt_frame_' . $key, $value, $id );
		}
		optika_save_product( $id );
		echo get_permalink( $id ), "\n";
	}

	$lenses = array(
		array( 'contact', 'Однодневные контактные линзы', '30 штук в упаковке', 2100, 30, 'Каждый день', 1, '<p>Линзы надевают утром и выбрасывают вечером, поэтому раствор и контейнер для них не нужны.</p><p>Первую пару подбирает врач: он проверит посадку линзы и научит надевать и снимать её.</p>' ),
		array( 'contact', 'Однодневные контактные линзы, 90 штук', '90 штук в упаковке', 5400, 90, 'Каждый день', 0, '' ),
		array( 'contact', 'Контактные линзы на две недели', '6 штук в упаковке', 2300, 6, 'Каждые две недели', 0, '' ),
		array( 'contact', 'Контактные линзы на месяц', '3 штуки в упаковке', 1900, 3, 'Каждый месяц', 1, '' ),
		array( 'glass', 'Линзы для очков из поликарбоната', 'Лёгкие и устойчивые к ударам', 2500, 'Поликарбонат', '1,59', 1, '<p>Поликарбонат лёгкий и устойчивый к ударам, поэтому его выбирают для активной жизни, спорта и детских очков.</p><p>Линзы подбираем по рецепту. Оправу можно добавить в той же заявке.</p>' ),
		array( 'glass', 'Линзы для очков из полимера', 'С упрочняющим покрытием', 1800, 'Полимер', '1,50', 0, '' ),
		array( 'glass', 'Линзы для очков, утончённые', 'Для сильных диоптрий', 4200, 'Полимер', '1,67', 1, '' ),
		array( 'glass', 'Линзы для очков, для контроля миопии', 'Для детей с близорукостью', 15000, 'Поликарбонат', '1,59', 0, '' ),
	);
	foreach ( $lenses as $i => $l ) {
		list( $kind, $title, $note, $price, $a, $b, $main, $desc ) = $l;
		$sku  = 'ПРИМЕР-Л' . ( $i + 1 );
		$id   = od_post( 'optika_lens', $sku, $title );
		$data = array(
			'kind' => $kind, 'note' => $note, 'sku' => $sku, 'price' => $price, 'from' => 'glass' === $kind ? 1 : 0, 'brand' => 'Из карточки товара',
			'photos' => array( od_image( 'demo-linzy-' . sprintf( '%02d', $i + 1 ), 'Условный товар: ' . $title, true ) ),
			'desc' => $desc ? $desc : '<p>Условный товар из макета. Настоящее описание клиника добавит в админке.</p>', 'on_main' => $main, 'order' => ( $i + 1 ) * 10,
		);
		$data += 'contact' === $kind
			? array( 'pack' => $a, 'replace' => $b, 'power' => 'От −0,50 до −6,00', 'radius' => '8,6', 'diameter' => '14,2', 'material' => 'Из карточки товара' )
			: array( 'material' => $a, 'index' => $b, 'coating' => 'Упрочняющее', 'purpose' => 'Близорукость, дальнозоркость, астигматизм' );
		foreach ( $data as $key => $value ) {
			update_field( 'field_opt_lens_' . $key, $value, $id );
		}
		optika_save_product( $id );
		echo get_permalink( $id ), "\n";
	}
}

function od_remove() {
	$ids = get_posts( array( 'post_type' => array( 'optika_frame', 'optika_lens', 'attachment' ), 'numberposts' => -1, 'post_status' => 'any', 'fields' => 'ids', 'meta_key' => '_optika_demo' ) );
	foreach ( $ids as $id ) {
		'attachment' === get_post_type( $id ) ? wp_delete_attachment( $id, true ) : wp_delete_post( $id, true );
	}
	foreach ( get_terms( array( 'taxonomy' => 'optika_brand', 'hide_empty' => false ) ) as $term ) {
		if ( ! $term->count && preg_match( '/^Бренд \d$/u', $term->name ) ) {
			wp_delete_term( $term->term_id, 'optika_brand' );
		}
	}
	echo 'удалено: ', count( $ids ), "\n";
}

/** Бренд, модель, цена, для кого, возраст, размеры, тип, материал, форма, цвета. */
function od_frames() {
	return array(
		array( 'Бренд 2', 'Модель 1', 7900, 'unisex', array(), array( 50, 19, 145 ), 'full', 'plastic', 'Панто', array( 'black', 'brown', 'green' ) ),
		array( 'Бренд 3', 'Модель 2', 6400, 'women', array(), array( 52, 18, 140 ), 'full', 'plastic', 'Кошачий глаз', array( 'red', 'black', 'violet' ) ),
		array( 'Бренд 4', 'Модель 3', 9200, 'men', array(), array( 54, 18, 145 ), 'half', 'metal', 'Прямоугольная', array( 'grey', 'black' ) ),
		array( 'Nano', 'Модель 4', 5900, 'kids', array( '4-7' ), array( 47, 17, 135 ), 'full', 'plastic', 'Круглая', array( 'blue', 'pink', 'green' ) ),
		array( 'Бренд 5', 'Модель 5', 11800, 'women', array(), array( 51, 17, 140 ), 'rimless', 'titan', 'Овальная', array( 'gold', 'silver' ) ),
		array( 'Бренд 3', 'Модель 6', 8300, 'unisex', array(), array( 46, 16, 130 ), 'full', 'metal', 'Круглая', array( 'gold', 'black' ) ),
		array( 'Бренд 4', 'Модель 7', 7400, 'men', array(), array( 56, 17, 145 ), 'full', 'combo', 'Прямоугольная', array( 'blue', 'black' ) ),
		array( 'Бренд 5', 'Модель 8', 4800, 'kids', array( '8-12', '13' ), array( 48, 18, 135 ), 'full', 'plastic', 'Прямоугольная', array( 'black', 'blue', 'red' ) ),
		array( 'Бренд 2', 'Модель 9', 8900, 'women', array(), array( 55, 18, 145 ), 'half', 'metal', 'Овальная', array( 'pink', 'gold' ) ),
		array( 'Бренд 5', 'Модель 10', 12500, 'men', array(), array( 57, 16, 150 ), 'rimless', 'titan', 'Прямоугольная', array( 'silver', 'grey' ) ),
		array( 'Nano', 'Модель 11', 5700, 'kids', array( '0-3', '4-7' ), array( 45, 15, 125 ), 'full', 'plastic', 'Овальная', array( 'green', 'orange' ) ),
		array( 'Бренд 6', 'Модель 12', 6900, 'unisex', array(), array( 53, 16, 140 ), 'full', 'plastic', 'Другая', array( 'green', 'brown' ) ),	);
}

$optika_step = array( 'pictures' => 'od_pictures', 'goods' => 'od_goods', 'remove' => 'od_remove' );
if ( empty( $args[0] ) || ! isset( $optika_step[ $args[0] ] ) ) {
	exit( "Укажите: pictures, goods или remove\n" );
}
if ( 'goods' === $args[0] && 'invizer.ru' === wp_parse_url( home_url(), PHP_URL_HOST ) ) {
	exit( "Условные товары на рабочий сайт не ставим\n" );
}
$optika_step[ $args[0] ]();
