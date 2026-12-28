<?php
/**
 * Оптика: варианты полей, выборка товаров и куски вёрстки, общие для страниц раздела.
 *
 * @package maintheme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Варианты полей. Ключи стоят в адресе фильтра и в списках выбора ACF, поэтому их не меняем. */

/** Для кого: подпись на карточке и подпись в фильтре. */
function optika_genders() {
	return array(
		'women'  => array( 'Женская', 'Женские' ),
		'men'    => array( 'Мужская', 'Мужские' ),
		'unisex' => array( 'Унисекс', 'Унисекс' ),
		'kids'   => array( 'Детская', 'Детские' ),
	);
}

function optika_ages() {
	return array(
		'0-3'  => '0–3 года',
		'4-7'  => '4–7 лет',
		'8-12' => '8–12 лет',
		'13'   => 'От 13 лет',
	);
}

function optika_sizes() {
	return array(
		's' => 'Маленький, до 49 мм',
		'm' => 'Средний, 50–53 мм',
		'l' => 'Большой, от 54 мм',
	);
}

function optika_types() {
	return array(
		'full'    => 'Ободковая',
		'half'    => 'Полуободковая',
		'rimless' => 'Безободковая',
	);
}

function optika_materials() {
	return array(
		'plastic' => 'Пластик',
		'metal'   => 'Металл',
		'titan'   => 'Титан',
		'combo'   => 'Комбинированный',
	);
}

/** Цвет: название и обычный оттенок кружка. */
function optika_colors() {
	return array(
		'black'  => array( 'чёрный', '#33343a' ),
		'brown'  => array( 'коричневый', '#8a5a3b' ),
		'grey'   => array( 'серый', '#7f8a94' ),
		'silver' => array( 'серебристый', '#a9b4bd' ),
		'gold'   => array( 'золотистый', '#c79a3e' ),
		'red'    => array( 'красный', '#d8433b' ),
		'pink'   => array( 'розовый', '#e8799f' ),
		'violet' => array( 'фиолетовый', '#7a6bd0' ),
		'blue'   => array( 'синий', '#1f5fae' ),
		'green'  => array( 'зелёный', '#4f9d4a' ),
		'orange' => array( 'оранжевый', '#ec8a2f' ),
	);
}

/** Размер по ширине линзы, мм. */
function optika_size_key( $width ) {
	return $width < 50 ? 's' : ( $width < 54 ? 'm' : 'l' );
}

/** Возраст словами. Соседние диапазоны объединяются: «0–3» и «4–7» → «0–7 лет», «8–12» и «от 13» → «от 8 лет». */
function optika_age_label( $ages ) {
	$parts = array();
	foreach ( array_keys( optika_ages() ) as $i => $key ) {
		$key = (string) $key; // «13» в ключах массива PHP превращает в число.
		if ( ! in_array( $key, $ages, true ) ) {
			continue;
		}
		list( $from, $to ) = array_pad( explode( '-', $key ), 2, '' );
		$last              = count( $parts ) - 1;
		if ( $last >= 0 && $parts[ $last ]['i'] === $i - 1 ) {
			$parts[ $last ]['to'] = $to;
			$parts[ $last ]['i']  = $i;
		} else {
			$parts[] = array(
				'from' => $from,
				'to'   => $to,
				'i'    => $i,
			);
		}
	}
	$text = array();
	foreach ( $parts as $p ) {
		if ( '' === $p['to'] ) {
			$text[] = '0' === $p['from'] ? 'любой возраст' : 'от ' . $p['from'] . ' лет';
		} else {
			$text[] = $p['from'] . '–' . $p['to'] . ( '3' === $p['to'] ? ' года' : ' лет' );
		}
	}
	return implode( ', ', $text );
}

function optika_price( $price, $from = false ) {
	return ( $from ? 'от ' : '' ) . number_format( (int) $price, 0, '', "\u{a0}" ) . "\u{a0}₽";
}

/** 1 штука, 3 штуки, 30 штук. */
function optika_pieces( $n ) {
	$a = $n % 10;
	$b = $n % 100;
	return $n . ' ' . ( 1 === $a && 11 !== $b ? 'штука' : ( $a > 1 && $a < 5 && ( $b < 12 || $b > 14 ) ? 'штуки' : 'штук' ) );
}

function optika_url( $path = '' ) {
	return home_url( '/optika/' . $path );
}

/* Товары */

/** Опубликованные товары: сначала по полю «Порядок», затем новые выше. */
function optika_items( $type ) {
	static $cache = array();
	if ( ! isset( $cache[ $type ] ) ) {
		$posts = get_posts(
			array(
				'post_type'   => $type,
				'numberposts' => -1,
				'orderby'     => array(
					'date' => 'DESC',
					'ID'   => 'DESC',
				),
			)
		);
		$items = array_map( 'optika_frame' === $type ? 'optika_frame' : 'optika_lens', wp_list_pluck( $posts, 'ID' ) );
		usort(
			$items,
			function ( $a, $b ) {
				return ( '' === $a['order'] ? PHP_INT_MAX : (int) $a['order'] ) <=> ( '' === $b['order'] ? PHP_INT_MAX : (int) $b['order'] );
			}
		);
		$cache[ $type ] = $items;
	}
	return $cache[ $type ];
}

function optika_frames() {
	return optika_items( 'optika_frame' );
}

/** @param string $kind contact или glass, пусто — все линзы. */
function optika_lenses( $kind = '' ) {
	return array_values(
		array_filter(
			optika_items( 'optika_lens' ),
			function ( $item ) use ( $kind ) {
				return '' === $kind || $item['type'] === $kind;
			}
		)
	);
}

/** Оправа в виде, удобном шаблонам. */
function optika_frame( $id ) {
	static $cache = array();
	if ( isset( $cache[ $id ] ) ) {
		return $cache[ $id ];
	}
	$brand  = get_field( 'frame_brand', $id );
	$gender = (string) get_field( 'frame_gender', $id );
	$ages   = 'kids' === $gender ? array_filter( array_map( 'strval', (array) get_field( 'frame_age', $id ) ), 'strlen' ) : array();
	$labels = optika_genders();
	$meta   = isset( $labels[ $gender ] ) ? $labels[ $gender ][0] : '';
	$age    = optika_age_label( $ages );
	$model  = (string) get_field( 'frame_model', $id );
	$name   = trim( ( $brand ? $brand->name . ' ' : '' ) . $model );
	$width  = (int) get_field( 'frame_lens_width', $id );
	$price  = (int) get_field( 'frame_price', $id );

	$palette = optika_colors();
	$colors  = array();
	foreach ( (array) get_field( 'frame_colors', $id ) as $row ) {
		if ( empty( $row['color'] ) || ! isset( $palette[ $row['color'] ] ) ) {
			continue;
		}
		list( $color, $hex ) = $palette[ $row['color'] ];
		$colors[]            = array(
			'key'   => $row['color'],
			'name'  => $color,
			'hex'   => $row['hex'] ? $row['hex'] : $hex,
			'image' => (string) wp_get_attachment_image_url( $row['front'], 'medium_large' ),
			'front' => (int) $row['front'],
			'side'  => (int) $row['side'],
			'face'  => (int) $row['face'],
		);
	}

	$cache[ $id ] = array(
		'id'         => $id,
		'type'       => 'frame',
		'url'        => get_permalink( $id ),
		'brand'      => $brand ? $brand->name : '',
		'brand_slug' => $brand ? $brand->slug : '',
		'model'      => $model,
		'name'       => $name,
		'title'      => 'Оправа ' . $name,
		'sku'        => (string) get_field( 'frame_sku', $id ),
		'price'      => $price,
		'price_text' => optika_price( $price ),
		'gender'     => $gender,
		'ages'       => $ages,
		'age_label'  => $age,
		'meta'       => $meta . ( $age ? ', ' . $age : '' ),
		'width'      => $width,
		'bridge'     => (int) get_field( 'frame_bridge', $id ),
		'temple'     => (int) get_field( 'frame_temple', $id ),
		'size'       => optika_size_key( $width ),
		'frame_type' => (string) get_field( 'frame_type', $id ),
		'material'   => (string) get_field( 'frame_material', $id ),
		'colors'     => $colors,
		'image'      => $colors ? $colors[0]['image'] : '',
		'on_main'    => (bool) get_field( 'frame_on_main', $id ),
		'order'      => (string) get_field( 'frame_order', $id ),
	);
	return $cache[ $id ];
}

/** Размер оправы одной строкой: 50–19–145. */
function optika_frame_size( $item ) {
	return $item['width'] . '–' . $item['bridge'] . '–' . $item['temple'];
}

/** Линзы в виде, удобном шаблонам. type: contact — контактные, glass — для очков. */
function optika_lens( $id ) {
	static $cache = array();
	if ( isset( $cache[ $id ] ) ) {
		return $cache[ $id ];
	}
	$type   = 'glass' === get_field( 'lens_kind', $id ) ? 'glass' : 'contact';
	$title  = (string) get_post_field( 'post_title', $id );
	$pack   = 'contact' === $type ? (int) get_field( 'lens_pack', $id ) : 0;
	$price  = (int) get_field( 'lens_price', $id );
	$from   = (bool) get_field( 'lens_from', $id );
	$photos = array_values( array_filter( array_map( 'intval', (array) get_field( 'lens_photos', $id ) ) ) );

	$cache[ $id ] = array(
		'id'         => $id,
		'type'       => $type,
		'kind_label' => 'glass' === $type ? 'Линзы для очков' : 'Контактные линзы',
		'url'        => get_permalink( $id ),
		// Одинаковые линзы продают разными упаковками: в заявке должно быть видно, какая выбрана.
		'name'       => $pack && false === strpos( $title, (string) $pack ) ? $title . ', ' . optika_pieces( $pack ) : $title,
		'title'      => $title,
		'brand'      => (string) get_field( 'lens_brand', $id ),
		'sku'        => (string) get_field( 'lens_sku', $id ),
		'price'      => $price,
		'from'       => $from,
		'price_text' => optika_price( $price, $from ),
		'note'       => (string) get_field( 'lens_note', $id ),
		'pack'       => $pack,
		'photos'     => $photos,
		'image'      => $photos ? (string) wp_get_attachment_image_url( $photos[0], 'medium_large' ) : '',
		'colors'     => array(),
		'on_main'    => (bool) get_field( 'lens_on_main', $id ),
		'order'      => (string) get_field( 'lens_order', $id ),
	);
	return $cache[ $id ];
}

/** До 4 товаров: сначала подходящие по каждому правилу по очереди, повторов нет. */
function optika_pick( $items, $rules ) {
	$picked = array();
	foreach ( $rules as $rule ) {
		foreach ( array_filter( $items, $rule ) as $item ) {
			$picked += array( $item['id'] => $item );
		}
	}
	return array_slice( $picked, 0, 4 );
}

/** Товары для страницы «Оптика»: с отметкой, при нехватке — первые по сортировке. */
function optika_main_items( $items ) {
	return optika_pick(
		$items,
		array(
			function ( $item ) {
				return $item['on_main'];
			},
			function () {
				return true;
			},
		)
	);
}

/** Похожие оправы: то же «для кого» и тип, затем то же «для кого», затем любые. */
function optika_similar( $current ) {
	$others = array_filter(
		optika_frames(),
		function ( $item ) use ( $current ) {
			return $item['id'] !== $current['id'];
		}
	);
	return optika_pick(
		$others,
		array(
			function ( $item ) use ( $current ) {
				return $item['gender'] === $current['gender'] && $item['frame_type'] === $current['frame_type'];
			},
			function ( $item ) use ( $current ) {
				return $item['gender'] === $current['gender'];
			},
			function () {
				return true;
			},
		)
	);
}

/* Вёрстка */

/** Картинка без srcset: при смене цвета скрипт меняет только src. */
function optika_img( $id, $size, $alt = '', $loading = 'lazy' ) {
	$src = $id ? wp_get_attachment_image_src( $id, $size ) : false;
	if ( ! $src ) {
		return '';
	}
	return sprintf(
		'<img src="%s" width="%d" height="%d" alt="%s" loading="%s" decoding="async">',
		esc_url( $src[0] ),
		$src[1],
		$src[2],
		esc_attr( $alt ),
		esc_attr( $loading )
	);
}

/** Страницы раздела для хлебных крошек: названия берутся из админки. */
function optika_parents( ...$paths ) {
	$items = array();
	foreach ( $paths as $path ) {
		$page = get_page_by_path( trim( 'optika/' . $path, '/' ) );
		if ( $page ) {
			$items[ $page->post_title ] = get_permalink( $page );
		}
	}
	return $items;
}

/** Хлебные крошки с разметкой, как на страницах услуг. Последний пункт без ссылки. */
function optika_crumbs( $items ) {
	$items = array( 'Главная' => home_url( '/' ) ) + $items;
	$i     = 0;
	echo '<ul class="breadcrumbs" itemscope itemtype="https://schema.org/BreadcrumbList">';
	foreach ( $items as $name => $url ) {
		++$i;
		$label = '<span itemprop="name">' . esc_html( $name ) . '</span>';
		echo '<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">'
			. ( $i < count( $items ) ? '<a itemprop="item" href="' . esc_url( $url ) . '">' . $label . '</a>' : $label ) // phpcs:ignore WordPress.Security.EscapeOutput
			. '<meta itemprop="position" content="' . (int) $i . '"></li>';
	}
	echo '</ul>';
}

/** Кнопка «Заказать»: все данные товара для формы лежат на ней. */
function optika_buy( $item, $css ) {
	$data = array(
		'order'   => $item['type'],
		'name'    => $item['name'],
		'article' => $item['sku'],
		'price'   => $item['price_text'],
		'url'     => $item['url'],
		'image'   => $item['image'],
	);
	if ( $item['colors'] ) {
		$colors = array();
		foreach ( $item['colors'] as $color ) {
			$colors[] = array(
				'name'  => $color['name'],
				'image' => $color['image'],
			);
		}
		$data['colors'] = wp_json_encode( $colors, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	}
	echo '<button type="button" class="btn-main ' . esc_attr( $css ) . '"';
	foreach ( $data as $key => $value ) {
		echo ' data-' . esc_attr( $key ) . '="' . esc_attr( $value ) . '"';
	}
	echo '>Заказать</button>';
}

/** Карточки товаров. $tag — уровень заголовка, $kind — подписывать вид линз. */
function optika_cards( $items, $tag = 'h3', $kind = false ) {
	foreach ( $items as $item ) {
		get_template_part( 'template-parts/optika/card', 'frame' === $item['type'] ? 'frame' : 'lens', compact( 'item', 'tag', 'kind' ) );
	}
}

/** Характеристики: незаполненные строки не выводятся. */
function optika_specs( $rows ) {
	echo '<dl class="opt-specs">';
	foreach ( array_filter( $rows, 'strlen' ) as $name => $value ) {
		echo '<div><dt>' . esc_html( $name ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
	}
	echo '</dl>';
}

/** Число с единицей, пустое значение остаётся пустым. */
function optika_mm( $value ) {
	return $value ? $value . ' мм' : '';
}

/** Рисунки шагов «Как заказать»: вариант выбирают в «Настройках оптики». */
function optika_icon( $key ) {
	$paths = array(
		'glasses' => '<circle cx="13" cy="26" r="8"/><circle cx="35" cy="26" r="8"/><path d="M21 25q3-3 6 0M5 24l-2-6M43 24l2-6"/>',
		'phone'   => '<path d="M15 6l6 9-4 5c2 5 6 9 11 11l5-4 9 6c0 6-4 9-9 9C19 41 7 29 6 15c0-5 3-9 9-9z"/>',
		'recipe'  => '<path d="M11 5h18l9 9v29H11zM29 5v9h9M17 23h14M17 30h14M17 37h8"/>',
		'lenses'  => '<circle cx="19" cy="24" r="14"/><path d="M27 12.500a14 14 0 1 1 0 23M12 21q2-5 7-6"/>',
		'bag'     => '<path d="M8 16h32l3 27H5zM16 21v-7a8 8 0 0 1 16 0v7"/>',
	);
	return isset( $paths[ $key ] ) ? '<svg viewBox="0 0 48 48" aria-hidden="true">' . $paths[ $key ] . '</svg>' : '';
}
