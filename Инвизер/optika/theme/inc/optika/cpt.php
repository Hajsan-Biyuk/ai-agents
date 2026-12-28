<?php
/**
 * Оптика: разделы админки «Оправы», «Линзы», «Настройки оптики».
 * Сами поля ACF лежат в админке: «Группы полей» → «Оптика: …».
 *
 * @package maintheme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'optika_register_types' );
function optika_register_types() {
	// Справочники только для админки: отдельных страниц на сайте у них нет.
	$dictionary = array(
		'public'             => false,
		'show_ui'            => true,
		'show_in_nav_menus'  => false,
		'show_in_quick_edit' => false,
		'rewrite'            => false,
		'query_var'          => false,
		'hierarchical'       => false,
		'meta_box_cb'        => false,
	);

	register_taxonomy(
		'optika_brand',
		'optika_frame',
		$dictionary + array(
			'labels' => array(
				'name'          => 'Бренды',
				'singular_name' => 'Бренд',
				'menu_name'     => 'Бренды',
				'all_items'     => 'Все бренды',
				'edit_item'     => 'Изменить бренд',
				'update_item'   => 'Сохранить бренд',
				'add_new_item'  => 'Добавить бренд',
				'new_item_name' => 'Название бренда',
				'search_items'  => 'Найти бренд',
				'not_found'     => 'Брендов пока нет',
				'back_to_items' => '← К списку брендов',
			),
		)
	);
	register_taxonomy(
		'optika_shape',
		'optika_frame',
		$dictionary + array(
			'labels' => array(
				'name'          => 'Формы',
				'singular_name' => 'Форма',
				'menu_name'     => 'Формы',
				'all_items'     => 'Все формы',
				'edit_item'     => 'Изменить форму',
				'update_item'   => 'Сохранить форму',
				'add_new_item'  => 'Добавить форму',
				'new_item_name' => 'Название формы',
				'search_items'  => 'Найти форму',
				'not_found'     => 'Форм пока нет',
				'back_to_items' => '← К списку форм',
			),
		)
	);

	register_post_type(
		'optika_frame',
		array(
			'labels'        => array(
				'name'               => 'Оправы',
				'singular_name'      => 'Оправа',
				'menu_name'          => 'Оправы',
				'all_items'          => 'Все оправы',
				'add_new'            => 'Добавить оправу',
				'add_new_item'       => 'Новая оправа',
				'new_item'           => 'Новая оправа',
				'edit_item'          => 'Изменить оправу',
				'view_item'          => 'Посмотреть на сайте',
				'search_items'       => 'Найти оправу',
				'not_found'          => 'Оправ пока нет',
				'not_found_in_trash' => 'В корзине оправ нет',
			),
			'public'        => true,
			'has_archive'   => false,
			'rewrite'       => array(
				'slug'       => 'optika/opravy',
				'with_front' => false,
				'feeds'      => false,
			),
			// Название собирается из бренда и модели, поля для него нет.
			'supports'      => false,
			'menu_icon'     => 'dashicons-visibility',
			'menu_position' => 21,
		)
	);
	register_post_type(
		'optika_lens',
		array(
			'labels'        => array(
				'name'               => 'Линзы',
				'singular_name'      => 'Линзы',
				'menu_name'          => 'Линзы',
				'all_items'          => 'Все линзы',
				'add_new'            => 'Добавить линзы',
				'add_new_item'       => 'Новые линзы',
				'new_item'           => 'Новые линзы',
				'edit_item'          => 'Изменить линзы',
				'view_item'          => 'Посмотреть на сайте',
				'search_items'       => 'Найти линзы',
				'not_found'          => 'Линз пока нет',
				'not_found_in_trash' => 'В корзине линз нет',
			),
			'public'        => true,
			'has_archive'   => false,
			'rewrite'       => array(
				'slug'       => 'optika/linzy',
				'with_front' => false,
				'feeds'      => false,
			),
			'supports'      => array( 'title' ),
			'menu_icon'     => 'dashicons-marker',
			'menu_position' => 22,
		)
	);

	if ( function_exists( 'acf_add_options_page' ) ) {
		acf_add_options_page(
			array(
				'page_title'      => 'Настройки оптики',
				'menu_title'      => 'Настройки оптики',
				'menu_slug'       => 'optika-settings',
				'capability'      => 'edit_posts',
				'position'        => 23,
				'icon_url'        => 'dashicons-admin-settings',
				'autoload'        => true,
				'update_button'   => 'Сохранить',
				'updated_message' => 'Настройки сохранены',
			)
		);
	}
}

add_filter( 'enter_title_here', 'optika_title_hint', 10, 2 );
function optika_title_hint( $text, $post ) {
	return 'optika_lens' === $post->post_type ? 'Название, например: Однодневные контактные линзы' : $text;
}

/* Название и адрес оправы собираются из бренда и модели, главное фото — из полей товара. */
add_action( 'acf/save_post', 'optika_save_product', 20 );
function optika_save_product( $id ) {
	static $busy = false;
	$type = is_numeric( $id ) ? get_post_type( $id ) : '';
	if ( $busy || ! in_array( $type, array( 'optika_frame', 'optika_lens' ), true ) ) {
		return;
	}

	// Главное фото нужно поиску по сайту и превью ссылок в мессенджерах.
	if ( 'optika_frame' === $type ) {
		$colors = get_field( 'frame_colors', $id );
		$photo  = $colors ? (int) $colors[0]['front'] : 0;
	} else {
		$photos = get_field( 'lens_photos', $id );
		$photo  = $photos ? (int) $photos[0] : 0;
	}
	if ( $photo ) {
		set_post_thumbnail( $id, $photo );
	} else {
		delete_post_thumbnail( $id );
	}

	if ( 'optika_frame' !== $type ) {
		return;
	}
	$brand = get_field( 'frame_brand', $id );
	$title = trim( ( $brand ? $brand->name . ' ' : '' ) . get_field( 'frame_model', $id ) );
	$post  = get_post( $id );
	$data  = array( 'ID' => $id );
	if ( '' !== $title && $title !== $post->post_title ) {
		$data['post_title'] = $title;
	}
	// Адрес ставим один раз: у опубликованного товара он не меняется, ссылки на него живут.
	if ( '' !== $title && ( '' === $post->post_name || (string) $id === $post->post_name ) ) {
		$data['post_name'] = sanitize_title( $title );
	}
	if ( count( $data ) > 1 ) {
		$busy = true;
		wp_update_post( wp_slash( $data ) );
		$busy = false;
	}
}

/* Артикул обязателен только у контактных линз: одним переключателем ACF это не описать. */
add_filter( 'acf/validate_value/name=lens_sku', 'optika_validate_sku', 10, 2 );
function optika_validate_sku( $valid, $value ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce проверяет ACF.
	$kind = isset( $_POST['acf']['field_opt_lens_kind'] ) ? $_POST['acf']['field_opt_lens_kind'] : '';
	return true === $valid && 'contact' === $kind && '' === trim( (string) $value ) ? 'Для контактных линз артикул обязателен' : $valid;
}

/* По цвету товар ищет фильтр, а менеджер узнаёт выбор из заявки: двух одинаковых цветов быть не должно. */
add_filter( 'acf/validate_value/name=frame_colors', 'optika_validate_colors', 10, 2 );
function optika_validate_colors( $valid, $value ) {
	if ( true !== $valid || ! is_array( $value ) ) {
		return $valid;
	}
	unset( $value['acfcloneindex'] );
	$used = array_filter( array_column( $value, 'field_opt_color_key' ) );
	return count( $used ) === count( array_unique( $used ) ) ? $valid : 'Один и тот же цвет добавлен дважды. Оставьте одну строку на цвет';
}

add_filter( 'manage_optika_frame_posts_columns', 'optika_frame_columns' );
function optika_frame_columns() {
	return array(
		'cb'         => '<input type="checkbox">',
		'opt_photo'  => 'Фото',
		'title'      => 'Название',
		'opt_brand'  => 'Бренд',
		'opt_gender' => 'Для кого',
		'opt_price'  => 'Цена',
		'opt_order'  => 'Порядок',
	);
}

add_filter( 'manage_optika_lens_posts_columns', 'optika_lens_columns' );
function optika_lens_columns() {
	return array(
		'cb'        => '<input type="checkbox">',
		'opt_photo' => 'Фото',
		'title'     => 'Название',
		'opt_kind'  => 'Вид',
		'opt_price' => 'Цена',
		'opt_order' => 'Порядок',
	);
}

add_action( 'manage_optika_frame_posts_custom_column', 'optika_column', 10, 2 );
add_action( 'manage_optika_lens_posts_custom_column', 'optika_column', 10, 2 );
function optika_column( $column, $id ) {
	$item = 'optika_frame' === get_post_type( $id ) ? optika_frame( $id ) : optika_lens( $id );
	$text = array(
		'opt_brand'  => $item['brand'],
		'opt_gender' => isset( $item['meta'] ) ? $item['meta'] : '',
		'opt_kind'   => isset( $item['kind_label'] ) ? $item['kind_label'] : '',
		'opt_price'  => $item['price_text'],
		'opt_order'  => $item['order'],
	);
	if ( 'opt_photo' === $column ) {
		echo wp_get_attachment_image( get_post_thumbnail_id( $id ), 'thumbnail', false, array( 'style' => 'width:80px;height:60px;object-fit:contain;background:#fff' ) );
	} elseif ( isset( $text[ $column ] ) && '' !== (string) $text[ $column ] ) {
		echo esc_html( $text[ $column ] );
	} else {
		echo '—';
	}
}

/* Список в админке идёт так же, как на сайте: по полю «Порядок», затем новые выше. */
add_filter( 'posts_orderby', 'optika_admin_orderby', 1000, 2 );
function optika_admin_orderby( $orderby, $query ) {
	global $wpdb;
	$keys = array(
		'optika_frame' => 'frame_order',
		'optika_lens'  => 'lens_order',
	);
	$type = $query->get( 'post_type' );
	if ( ! is_admin() || ! $query->is_main_query() || ! is_string( $type ) || ! isset( $keys[ $type ] ) || $query->is_search() || isset( $_GET['orderby'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return $orderby;
	}
	return $wpdb->prepare( "COALESCE( ( SELECT NULLIF( meta_value, '' ) + 0 FROM {$wpdb->postmeta} WHERE post_id = {$wpdb->posts}.ID AND meta_key = %s LIMIT 1 ), 999999999 ), {$wpdb->posts}.post_date DESC", $keys[ $type ] );
}

/* Перетаскивание из плагина Post Types Order на порядок товаров не влияет, поэтому в этих списках его нет. */
add_filter( 'pto/get_options', 'optika_no_dragging' );
function optika_no_dragging( $options ) {
	foreach ( array( 'optika_frame', 'optika_lens' ) as $type ) {
		$options['allow_reorder_default_interfaces'][ $type ]              = 'no';
		$options['show_reorder_interfaces'][ 'edit.php?post_type=' . $type ] = 'hide';
	}
	return $options;
}

/* Поля товара и страницы — выше блока Yoast. */
add_filter( 'wpseo_metabox_prio', 'optika_yoast_below' );
function optika_yoast_below( $priority ) {
	$post = get_post();
	return $post && ( in_array( $post->post_type, array( 'optika_frame', 'optika_lens' ), true ) || in_array( get_page_template_slug( $post ), array( 'page-optika.php', 'page-opravy.php', 'page-linzy.php' ), true ) ) ? 'low' : $priority;
}

add_action( 'admin_head', 'optika_admin_css' );
function optika_admin_css() {
	$screen = get_current_screen();
	if ( $screen && in_array( $screen->id, array( 'edit-optika_frame', 'edit-optika_lens' ), true ) ) {
		echo '<style>.column-opt_photo{width:90px}.column-opt_order{width:80px}</style>';
	}
}
