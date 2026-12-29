<?php
/**
 * Template Name: Для бизнеса — сегмент
 *
 * Коммерческая страница сегмента (потомок /dlya-biznesa/). Секции — JSON в мета-поле sb_biz,
 * текст «о поставках» — содержимое страницы. Стили — от шаблона «Для бизнеса» (.page-business).
 * SHEER 2026-11-26.
 *
 * @package maintheme
 */

get_header();

if ( ! function_exists( 'sabona_biz_img' ) ) {
	function sabona_biz_img( $image ) {
		if ( is_array( $image ) ) {
			if ( ! empty( $image['url'] ) ) {
				return $image['url'];
			}
			if ( ! empty( $image['ID'] ) ) {
				$url = wp_get_attachment_url( (int) $image['ID'] );
				return $url ? $url : '';
			}
		}
		if ( is_numeric( $image ) ) {
			$url = wp_get_attachment_url( (int) $image );
			return $url ? $url : '';
		}
		$path = trim( (string) $image );
		if ( $path === '' ) {
			return '';
		}
		if ( preg_match( '#^https?://#', $path ) ) {
			return $path;
		}
		return get_template_directory_uri() . '/' . ltrim( $path, '/' );
	}
}

if ( ! function_exists( 'sabona_biz_lines' ) ) {
	function sabona_biz_lines( $text ) {
		$lines = preg_split( '/\r\n|\r|\n/', (string) $text );
		$lines = array_map( 'trim', $lines );
		return array_values( array_filter( $lines ) );
	}
}

if ( ! function_exists( 'sabona_biz_icon' ) ) {
	function sabona_biz_icon( $name ) {
		$icons = array(
			'check' => '<svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true"><path d="M14.9988 4.5L6.74963 12.7494L3 8.99967" stroke="#156E00" stroke-width="2" stroke-linecap="round"/></svg>',
			'pin'   => '<svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true"><path d="M14.9988 7.50007C14.9988 11.2452 10.845 15.1455 9.4501 16.3501C9.32016 16.4479 9.16198 16.5007 8.9994 16.5007C8.83682 16.5007 8.67864 16.4479 8.5487 16.3501C7.15383 15.1455 3 11.2452 3 7.50007C3 5.90862 3.63208 4.38236 4.75718 3.25703C5.88229 2.13171 7.40826 1.49951 8.9994 1.49951C10.5905 1.49951 12.1165 2.13171 13.2416 3.25703C14.3667 4.38236 14.9988 5.90862 14.9988 7.50007ZM11.2492 7.50007C11.2492 8.74282 10.2419 9.75027 8.9994 9.75027C7.75688 9.75027 6.74963 8.74282 6.74963 7.50007C6.74963 6.25731 7.75688 5.24986 8.9994 5.24986C10.2419 5.24986 11.2492 6.25731 11.2492 7.50007Z" stroke="#156E00" stroke-width="2" stroke-linecap="round"/></svg>',
			'file'  => '<svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true"><path d="M10.4992 1.49951H4.49985C4.10206 1.49951 3.72057 1.65756 3.4393 1.93889C3.15802 2.22022 3 2.60178 3 2.99963V15.0006C3 15.3984 3.15802 15.78 3.4393 16.0613C3.72057 16.3427 4.10206 16.5007 4.49985 16.5007H13.4989C13.8967 16.5007 14.2782 16.3427 14.5595 16.0613C14.8408 15.78 14.9988 15.3984 14.9988 15.0006V5.99987M10.4992 1.49951C10.7366 1.49913 10.9718 1.54572 11.1911 1.6366C11.4104 1.72748 11.6096 1.86086 11.7771 2.02906L14.4679 4.72027C14.6365 4.88791 14.7702 5.08731 14.8613 5.30694C14.9525 5.52657 14.9992 5.76208 14.9988 5.99987M10.4992 1.49951V5.24981C10.4992 5.44874 10.5783 5.63952 10.7189 5.78018C10.8595 5.92085 11.0503 5.99987 11.2492 5.99987L14.9988 5.99987M7.49955 6.74993H5.9997M11.9991 9.75017H5.9997M11.9991 12.7504H5.9997" stroke="#156E00" stroke-width="2" stroke-linecap="round"/></svg>',
			'list'  => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M11 17H20" stroke="#156E00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M8 15L5.5 18L4 17" stroke="#156E00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M11 12H20" stroke="#156E00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M8 10L5.5 13L4 12.0001" stroke="#156E00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M11 7H20" stroke="#156E00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M8 5L5.5 8L4 7" stroke="#156E00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
			'warehouse' => '<svg width="36" height="36" viewBox="0 0 36 36" fill="none" aria-hidden="true"><path d="M17.2484 1.89844C17.0445 1.94062 16.6859 2.04609 16.4609 2.1375C16.2289 2.22891 13.2336 3.98672 9.79531 6.04688C4.01563 9.51328 3.51641 9.82969 3.05234 10.2938C2.47578 10.8703 2.09609 11.5664 1.93438 12.3398C1.77969 13.0781 1.77969 30.0938 1.93438 30.832C2.19453 32.0695 3.00313 33.1383 4.1 33.6797C4.82422 34.0383 5.45 34.1719 6.41328 34.1719H7.17266L7.18672 25.7484L7.20781 17.332L7.40469 16.9312C7.67891 16.3758 8.13594 15.9258 8.70547 15.6586L9.17656 15.4336H18.0008H26.825L27.2961 15.6586C27.8656 15.9258 28.3227 16.3758 28.5969 16.9312L28.7938 17.332L28.8148 25.7484L28.8289 34.1719H29.5883C30.5516 34.1719 31.1773 34.0383 31.9016 33.6797C32.6891 33.293 33.2938 32.6883 33.6805 31.9008C34.2008 30.8461 34.1797 31.3523 34.1586 21.3539L34.1375 12.4102L33.9828 11.9531C33.7578 11.2922 33.3641 10.6734 32.8719 10.2023C32.2883 9.64688 19.9977 2.25703 19.2875 2.03906C18.7461 1.87031 17.7758 1.80703 17.2484 1.89844ZM21.4953 9.7875C22.2055 10.1813 22.2617 11.1867 21.5938 11.6438L21.3406 11.8125H18.0008H14.6609L14.4078 11.6438C13.8383 11.257 13.768 10.3992 14.2602 9.96328C14.6117 9.64688 14.7664 9.63281 18.1063 9.65391C20.9609 9.66797 21.2914 9.68203 21.4953 9.7875Z" fill="#156E00"/><path d="M15.3139 18.6047C14.8709 18.7383 14.449 19.2164 14.3436 19.7086C14.2873 19.9547 14.2662 20.8477 14.2873 22.4297C14.3084 24.6867 14.3154 24.7992 14.4631 25.0664C14.6319 25.3898 14.8498 25.6008 15.1662 25.7625C15.3631 25.8609 15.7358 25.875 17.9998 25.875C20.2639 25.875 20.6365 25.8609 20.8334 25.7625C21.1498 25.6008 21.3678 25.3898 21.5365 25.0664C21.6842 24.7992 21.6912 24.6867 21.7123 22.4297C21.7404 19.7086 21.7194 19.5047 21.2975 19.0266C20.8475 18.5133 20.6998 18.4922 17.9717 18.4992C16.1576 18.4992 15.574 18.5273 15.3139 18.6047Z" fill="#156E00"/><path d="M10.5336 26.9299C10.1961 27.1127 9.87968 27.5065 9.77421 27.8721C9.71796 28.069 9.7039 28.9127 9.71796 30.6213L9.73906 33.0822L9.93593 33.4127C10.0625 33.6307 10.2453 33.8135 10.4633 33.94L10.7937 34.1369L13.1844 34.158C14.7523 34.1721 15.6945 34.158 15.9336 34.1018C16.3555 34.0104 16.7562 33.708 16.9531 33.3213C17.0867 33.0541 17.0937 32.9275 17.0726 30.3822L17.0516 27.7174L16.8406 27.415C16.7281 27.2533 16.4891 27.0424 16.3203 26.951C16.0109 26.7893 15.9969 26.7893 13.4023 26.7893C10.9625 26.7963 10.7797 26.8033 10.5336 26.9299Z" fill="#156E00"/><path d="M19.6813 26.951C19.5125 27.0424 19.2805 27.2533 19.161 27.415L18.95 27.7174L18.9289 30.3822C18.9078 32.9275 18.9149 33.0541 19.0485 33.3213C19.2453 33.708 19.6461 34.0104 20.068 34.1018C20.3071 34.158 21.2493 34.1721 22.8172 34.158C25.4258 34.1369 25.3977 34.1369 25.8336 33.708C26.2696 33.2721 26.2625 33.3072 26.2836 30.6213C26.3047 27.9354 26.2907 27.7525 25.9321 27.3236C25.4891 26.7893 25.4961 26.7893 22.5852 26.7893C20.0047 26.7893 19.9907 26.7893 19.6813 26.951Z" fill="#156E00"/></svg>',
			'truck' => '<svg width="36" height="36" viewBox="0 0 36 36" fill="none" aria-hidden="true"><g clip-path="url(#biz-icon-truck)"><path d="M6.11812 0.133593C3.12984 0.773438 0.753273 3.15703 0.134523 6.14531C-0.0271956 6.94687 -0.0412581 8.39531 0.106398 9.18984C0.324367 10.35 0.830617 11.482 1.54077 12.4172C1.7728 12.7195 3.2564 14.2664 4.84546 15.8555L7.73531 18.7383L10.6251 15.8555C12.2142 14.2664 13.6978 12.7195 13.9298 12.4172C14.64 11.482 15.1462 10.35 15.3642 9.18281C15.5048 8.44453 15.5048 7.02422 15.3642 6.28594C14.7666 3.14297 12.3267 0.703125 9.19077 0.105469C8.41734 -0.0421886 6.88452 -0.0281258 6.11812 0.133593ZM8.82515 3.34687C9.59859 3.52969 10.2455 3.90937 10.9064 4.57031C11.8486 5.49844 12.2353 6.42656 12.2353 7.73438C12.2353 9.03516 11.8486 9.96328 10.9064 10.9055C9.96421 11.8477 9.03609 12.2344 7.73531 12.2344C6.43452 12.2344 5.51343 11.8477 4.57124 10.8984C3.62905 9.96328 3.2353 9.02812 3.2353 7.73438C3.2353 6.51094 3.62202 5.53359 4.45874 4.65469C5.62593 3.42422 7.18687 2.96016 8.82515 3.34687Z" fill="#156E00"/><path d="M6.87667 5.37891C6.18057 5.63906 5.58995 6.25781 5.37198 6.94688C5.21026 7.47422 5.25948 8.34609 5.49151 8.82422C5.70245 9.26719 6.19464 9.76641 6.64464 9.98438C6.94698 10.1391 7.09464 10.1602 7.73448 10.1602C8.37432 10.1602 8.52198 10.1391 8.82432 9.98438C9.54151 9.63281 10.0829 8.89453 10.1884 8.12109C10.3009 7.29141 10.0618 6.53906 9.49229 5.97656C8.99307 5.47031 8.59932 5.30859 7.80479 5.29453C7.36182 5.28047 7.04542 5.30859 6.87667 5.37891Z" fill="#156E00"/><path d="M13.2891 17.1842V18.274L15.6305 18.2951C17.8805 18.3162 17.9719 18.3232 18.2531 18.4709C18.7242 18.724 18.9633 18.9631 19.1883 19.4201C19.7016 20.4396 19.3219 21.5998 18.2883 22.1271L17.8453 22.3592H15.6234C12.4875 22.3592 11.7141 22.4717 10.4344 23.0975C9.17578 23.7232 7.98047 24.9045 7.38984 26.1139C6.8625 27.1896 6.67969 27.9842 6.67969 29.1725C6.67969 30.41 6.8625 31.2256 7.36875 32.2381C8.23359 33.9748 9.65391 35.1701 11.5805 35.7678L12.1992 35.9646L18.7242 35.9857L25.2422 36.0068V34.91V33.8201H19.0406C12.15 33.8201 12.4102 33.8342 11.4047 33.349C10.6383 32.9764 9.70312 32.0412 9.33047 31.2748C8.95078 30.4943 8.83828 29.9318 8.87344 29.0037C8.92266 27.7521 9.32344 26.8311 10.2023 25.9521C10.9617 25.1928 11.8266 24.7639 12.8953 24.6162C13.1977 24.574 14.4703 24.5389 15.7289 24.5389C17.5852 24.5389 18.0984 24.5178 18.45 24.4264C19.8914 24.0537 21.1008 22.8443 21.4734 21.3959C21.6211 20.8404 21.6141 19.7928 21.4734 19.2373C21.1008 17.8029 19.9055 16.6146 18.457 16.242C17.9648 16.1154 17.6766 16.1014 15.5953 16.1014H13.2891V17.1842Z" fill="#156E00"/><path d="M29.659 22.4297C28.4285 22.5844 27.2613 23.1539 26.3684 24.0469C25.8621 24.5531 25.5809 24.968 25.2434 25.6852C24.8848 26.4656 24.7441 27.1406 24.7441 28.0898C24.7441 29.0602 24.9129 29.7492 25.3629 30.6562C25.6863 31.3172 25.7074 31.3383 28.0348 33.6797L30.3762 36.0352L32.5629 33.8555C34.7566 31.6617 35.1434 31.2188 35.516 30.4242C36.0152 29.3555 36.1559 27.8367 35.8605 26.6766C35.1574 23.8992 32.4996 22.0852 29.659 22.4297Z" fill="#156E00"/></g><defs><clipPath id="biz-icon-truck"><rect width="36" height="36" fill="white"/></clipPath></defs></svg>',
			'docs'  => '<svg width="36" height="32" viewBox="0 0 36 32" fill="none" aria-hidden="true"><path d="M13.2832 0.0747233C12.5589 0.279743 11.8839 0.866519 11.5464 1.59469C11.3566 1.99766 11.3566 2.00473 11.3355 3.92059L11.3144 5.85059H7.18697C2.68688 5.85059 2.62359 5.85766 1.87123 6.26063C1.35091 6.53634 0.63371 7.28572 0.366517 7.81594C0.02901 8.50876 -0.0131783 8.85517 0.0219787 10.6862C0.0430728 12.1001 0.0711984 12.39 0.204795 12.8354C0.704024 14.525 1.94858 15.9389 3.51658 16.6035C4.10019 16.8509 16.1731 20.3928 16.8762 20.5271C17.5442 20.6473 18.4513 20.6473 19.1263 20.5271C19.8294 20.3998 31.8812 16.865 32.4789 16.6105C34.0469 15.946 35.3055 14.5179 35.7977 12.8354C35.9313 12.39 35.9524 12.0931 35.9805 10.6862C36.0227 8.86224 35.9805 8.51583 35.636 7.81594C35.3688 7.28572 34.6516 6.53634 34.1313 6.26063C33.3789 5.85766 33.3156 5.85059 28.8226 5.85059H24.6881L24.667 3.92059C24.6459 2.00473 24.6459 1.99766 24.4561 1.59469C24.1959 1.02912 23.7037 0.520108 23.1412 0.244395L22.6771 0.0181669L18.1419 0.00402728C14.6965 -0.0101123 13.5293 0.011098 13.2832 0.0747233ZM22.1849 2.49253L22.3607 2.6622V4.25993V5.85059H18.0012H13.6418V4.25993V2.6622L13.8176 2.49253L13.9863 2.31579H18.0012H22.0162L22.1849 2.49253Z" fill="#156E00"/><path d="M7.5586e-06 22.6198C7.5586e-06 28.9754 -0.00702383 28.8623 0.407828 29.6329C0.682052 30.1489 1.3641 30.8206 1.87739 31.0821C2.7985 31.5417 1.63832 31.5134 18.0004 31.5134C34.278 31.5134 33.1952 31.5417 34.0882 31.1033C34.5734 30.87 35.3257 30.1348 35.5929 29.6329C36.0078 28.8552 36.0007 28.9754 36.0007 22.6198V16.7945L35.5648 17.2045C35.0093 17.7206 34.0108 18.371 33.364 18.6396C33.0968 18.7527 32.4007 18.9931 31.817 19.1698C29.349 19.9122 21.4668 22.2098 20.4895 22.4714C18.5558 22.9804 17.4449 22.9804 15.5042 22.4643C13.5354 21.9482 3.34695 18.9224 2.74928 18.682C1.98286 18.371 1.10394 17.8054 0.492205 17.2469L7.5586e-06 16.7945V22.6198Z" fill="#156E00"/></svg>',
		);
		return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
	}
}

$sb_id     = get_the_ID();
$sb_parent = wp_get_post_parent_id( $sb_id );
$sb_data   = json_decode( (string) get_post_meta( $sb_id, 'sb_biz', true ), true );
if ( ! is_array( $sb_data ) ) {
	$sb_data = array();
}
$sb_segment = isset( $sb_data['segment'] ) ? (string) $sb_data['segment'] : '';
$sb_points  = isset( $sb_data['points'] ) && is_array( $sb_data['points'] ) ? $sb_data['points'] : array();
$sb_cats    = isset( $sb_data['cats'] ) && is_array( $sb_data['cats'] ) ? $sb_data['cats'] : array();
$sb_faq     = isset( $sb_data['faq'] ) && is_array( $sb_data['faq'] ) ? $sb_data['faq'] : array();
$sb_img     = ! empty( $sb_data['image'] ) ? sabona_biz_img( $sb_data['image'] ) : '';
$sb_catalog = ! empty( $sb_data['catalog_url'] ) ? $sb_data['catalog_url'] : '/katalog/';

$sb_form_id = $sb_parent ? (int) get_field( 'biz_form_cf7', $sb_parent ) : 0;
if ( ! $sb_form_id ) {
	$sb_form_id = (int) get_option( 'sabona_biz_form_id' );
}
$sb_phone = $sb_parent ? (string) get_field( 'biz_calc_phone', $sb_parent ) : '';
$sb_email = $sb_parent ? (string) get_field( 'biz_calc_email', $sb_parent ) : '';

$sb_stats = array(
	array( '1 000+', 'позиций упаковки и хозтоваров' ),
	array( '80%', 'позиций всегда в наличии' ),
	array( '3–5 дней', 'доставка своим транспортом' ),
	array( '1 500+ м²', 'склад в Симферополе' ),
);
$sb_terms = array(
	array( 'icon' => 'check', 'title' => 'Заказ и цена', 'points' => array( 'Сборный заказ: упаковка, посуда и хозтовары одной отгрузкой', 'Крупным партиям и сетям — дополнительные скидки' ) ),
	array( 'icon' => 'pin', 'title' => 'Доставка', 'points' => array( 'Свой транспорт по Крыму, Севастополю и новым территориям', 'Обычно 3–5 дней', 'Бесплатно до рампы: по Крыму от 3 000 ₽, по новым территориям от 20 000 ₽', 'Самовывоз: Симферополь, ул. Объездная, 4' ) ),
	array( 'icon' => 'file', 'title' => 'Оплата и документы', 'points' => array( 'Расчётный счёт с НДС или наличные', 'Скидка 5% за наличный расчёт', 'Отсрочка платежа для постоянных клиентов', 'УПД, сертификаты, ЭДО' ) ),
);
$sb_steps = array(
	array( 'Заявка', 'Оставьте заявку или позвоните: пришлите список позиций или опишите задачу.' ),
	array( 'Наличие и счёт', 'Менеджер свяжется, проверит наличие на складе и выставит счёт.' ),
	array( 'Сборка', 'Собираем заказ на складе в Симферополе, ул. Объездная, 4.' ),
	array( 'Доставка', 'Привозим своим транспортом, обычно за 3–5 дней, или отдаём самовывозом.' ),
);

$sb_faq_ld = array();
foreach ( $sb_faq as $sb_item ) {
	if ( ! empty( $sb_item['q'] ) && ! empty( $sb_item['a'] ) ) {
		$sb_faq_ld[] = array(
			'@type'          => 'Question',
			'name'           => wp_strip_all_tags( $sb_item['q'] ),
			'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $sb_item['a'] ) ),
		);
	}
}
$sb_siblings = $sb_parent ? get_pages( array( 'child_of' => $sb_parent, 'parent' => $sb_parent, 'exclude' => array( $sb_id ), 'sort_column' => 'menu_order', 'post_status' => 'publish' ) ) : array();
?>
<style id="sb-biz-seg-css">
.sb-text { font-size: 16px; line-height: 1.6; color: #333; max-width: 860px; }
.sb-text p { margin: 0 0 16px; }
.sb-text h2 { font-size: 24px; line-height: 1.3; font-weight: 700; margin: 36px 0 16px; }
.sb-text h3 { font-size: 18px; line-height: 1.35; font-weight: 700; margin: 24px 0 8px; }
.sb-text > :first-child, .sb-text section > h2:first-child { margin-top: 0; }
.sb-text ul { margin: 0 0 16px; padding-left: 24px; }
.sb-text ul li { list-style: disc; margin-bottom: 6px; }
.sb-text a { text-decoration: underline; }
.sb-text table { width: 100%; max-width: 560px; border-collapse: collapse; margin: 0 0 16px; font-size: 15px; }
.sb-text th, .sb-text td { border: 1px solid #e2e2e2; padding: 8px 12px; text-align: left; vertical-align: top; }
.sb-text th { background: #f6f6f6; font-weight: 700; }
.sb-text .seo-faq { margin-top: 40px; padding-top: 32px; border-top: 1px solid #e2e2e2; }
.sb-text .seo-faq h3 + p { margin-bottom: 20px; }
@media (max-width: 575px) {
  .sb-text h2 { font-size: 20px; }
  .sb-text h3 { font-size: 17px; }
  .sb-text table { font-size: 14px; }
  .sb-text th, .sb-text td { padding: 6px 8px; }
}
.page-business .sb-crumbs { margin-bottom: 20px; }
.page-business .sb-biz-seg .biz-dir { display: flex; flex-direction: column; }
.page-business a.biz-dir__photo { display: block; flex: none; }
.page-business .sb-biz-seg .biz-dir__link { margin-top: auto; }
.page-business .sb-hero-actions .btn-simple { height: 52px; padding: 0 28px; font-size: 16px; }
.page-business .sb-hero-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 16px 24px; }
.page-business .sb-hero-actions .btn-simple { white-space: nowrap; margin: 0; }
.page-business .sb-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-top: 36px; }
.page-business .sb-stat { padding: 20px 22px; border-radius: 16px; background: #F4F8F2; }
.page-business .sb-stat__num { display: block; font-family: "Montserrat", sans-serif; font-size: 30px; font-weight: 700; line-height: 1.1; color: #156E00; }
.page-business .sb-stat__label { display: block; margin-top: 6px; font-size: 15px; line-height: 1.4; }
.page-business .sb-about .sb-text { max-width: 900px; }
.page-business .sb-about .sb-text h2 { font-size: 22px; margin-top: 28px; }
.page-business .sb-others .biz-segments { margin-top: 0; }
.page-business .sb-others .biz-segments__list { display: flex; flex-wrap: wrap; gap: 10px; }
@media (max-width: 991px) { .page-business .sb-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } .page-business .biz-hero__photo { margin-top: 28px; min-height: 240px; } }
@media (max-width: 575px) { .page-business .sb-stat__num { font-size: 24px; } .page-business .sb-stat { padding: 16px; } .page-business .sb-hero-actions .biz-btn, .page-business .sb-hero-actions .btn-simple { width: 100%; min-width: 0; } }
</style>

<main class="page-business sb-biz-seg">
	<section class="biz-hero">
		<div class="container">
			<ul class="breadcrumbs sb-crumbs">
				<li><a href="/">Главная</a></li>
				<?php if ( $sb_parent ) { ?>
					<li><a href="<?php echo esc_url( get_permalink( $sb_parent ) ); ?>"><?php echo esc_html( get_the_title( $sb_parent ) ); ?></a></li>
				<?php } ?>
				<li><?php the_title(); ?></li>
			</ul>
			<div class="row biz-hero__top">
				<div class="col-lg-7">
					<h1 class="biz-hero__title"><?php the_title(); ?></h1>
					<?php if ( ! empty( $sb_data['lead'] ) ) { ?>
						<p class="biz-hero__lead"><?php echo esc_html( $sb_data['lead'] ); ?></p>
					<?php } ?>
					<?php if ( $sb_points ) { ?>
						<ul class="biz-points">
							<?php foreach ( $sb_points as $sb_point ) { ?>
								<li><?php echo esc_html( $sb_point ); ?></li>
							<?php } ?>
						</ul>
					<?php } ?>
					<div class="sb-hero-actions">
						<a class="btn-main biz-btn" href="#sb-biz-form">Получить расчёт</a>
						<a class="btn-simple" href="<?php echo esc_url( $sb_catalog ); ?>">Смотреть каталог</a>
					</div>
				</div>
				<div class="col-lg-5">
					<?php if ( $sb_img ) { ?>
						<div class="biz-hero__photo">
							<img src="<?php echo esc_url( $sb_img ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>">
						</div>
					<?php } ?>
				</div>
			</div>
			<div class="sb-stats">
				<?php foreach ( $sb_stats as $sb_stat ) { ?>
					<div class="sb-stat">
						<span class="sb-stat__num"><?php echo esc_html( $sb_stat[0] ); ?></span>
						<span class="sb-stat__label"><?php echo esc_html( $sb_stat[1] ); ?></span>
					</div>
				<?php } ?>
			</div>
		</div>
	</section>

	<?php if ( $sb_cats ) { ?>
	<section class="biz-section">
		<div class="container">
			<h2 class="biz-section__title"><?php echo esc_html( ! empty( $sb_data['cats_title'] ) ? $sb_data['cats_title'] : 'Ассортимент' ); ?></h2>
			<div class="row biz-dirs">
				<?php foreach ( $sb_cats as $sb_cat ) { ?>
					<div class="col-md-6 col-lg-4">
						<article class="biz-dir">
							<?php if ( ! empty( $sb_cat['img'] ) ) { ?>
								<a class="biz-dir__photo" href="<?php echo esc_url( $sb_cat['url'] ); ?>" tabindex="-1" aria-hidden="true">
									<img src="<?php echo esc_url( $sb_cat['img'] ); ?>" alt="" loading="lazy" decoding="async">
								</a>
							<?php } ?>
							<h3 class="biz-dir__title"><?php echo esc_html( $sb_cat['title'] ); ?></h3>
							<p class="biz-dir__text"><?php echo esc_html( $sb_cat['text'] ); ?></p>
							<a class="biz-dir__link" href="<?php echo esc_url( $sb_cat['url'] ); ?>">Смотреть в каталоге <span aria-hidden="true">↗</span></a>
						</article>
					</div>
				<?php } ?>
			</div>
		</div>
	</section>
	<?php } ?>

	<section class="biz-section biz-section_terms">
		<div class="container">
			<div class="biz-panel">
				<div class="biz-panel__head">
					<h2 class="biz-section__title">Условия: цена, доставка, оплата</h2>
					<div class="biz-badge">Опт — <strong>от любой суммы</strong></div>
				</div>
				<div class="biz-terms">
					<?php foreach ( $sb_terms as $sb_term ) { ?>
						<article class="biz-term">
							<div class="biz-term__head">
								<span class="biz-term__icon"><?php echo sabona_biz_icon( $sb_term['icon'] ); ?></span>
								<h3><?php echo esc_html( $sb_term['title'] ); ?></h3>
							</div>
							<ul>
								<?php foreach ( $sb_term['points'] as $sb_line ) { ?>
									<li><?php echo esc_html( $sb_line ); ?></li>
								<?php } ?>
							</ul>
						</article>
					<?php } ?>
				</div>
			</div>
		</div>
	</section>

	<section class="biz-section biz-section_steps">
		<div class="container">
			<h2 class="biz-section__title">Как заказать</h2>
			<div class="biz-steps">
				<?php foreach ( $sb_steps as $sb_i => $sb_step ) { ?>
					<?php if ( $sb_i > 0 ) { ?>
						<div class="biz-steps__arrow" aria-hidden="true"></div>
					<?php } ?>
					<article class="biz-step<?php echo $sb_i === count( $sb_steps ) - 1 ? ' is-accent' : ''; ?>">
						<div class="biz-step__head">
							<span class="biz-step__num"><?php echo (int) ( $sb_i + 1 ); ?></span>
							<h3><?php echo esc_html( $sb_step[0] ); ?></h3>
						</div>
						<p><?php echo esc_html( $sb_step[1] ); ?></p>
					</article>
				<?php } ?>
			</div>
		</div>
	</section>

	<?php
	$sb_content = '';
	while ( have_posts() ) {
		the_post();
		$sb_content = apply_filters( 'the_content', get_the_content() );
	}
	if ( trim( wp_strip_all_tags( $sb_content ) ) !== '' ) {
	?>
	<section class="biz-section sb-about">
		<div class="container">
			<?php echo $sb_content; ?>
		</div>
	</section>
	<?php } ?>

	<?php if ( $sb_faq ) { ?>
	<section class="biz-section">
		<div class="container">
			<h2 class="biz-section__title">Частые вопросы</h2>
			<div class="biz-faq">
				<?php foreach ( $sb_faq as $sb_i => $sb_item ) {
					$sb_open = 0 === $sb_i;
					?>
					<div class="biz-faq__item<?php echo $sb_open ? ' is-open' : ''; ?>">
						<button class="biz-faq__q" type="button" aria-expanded="<?php echo $sb_open ? 'true' : 'false'; ?>">
							<span><?php echo esc_html( $sb_item['q'] ); ?></span>
							<i class="far fa-chevron-down" aria-hidden="true"></i>
						</button>
						<div class="biz-faq__a"><?php echo esc_html( $sb_item['a'] ); ?></div>
					</div>
				<?php } ?>
			</div>
		</div>
	</section>
	<?php } ?>

	<section class="biz-calc biz-calc_form">
		<div class="container">
			<div class="biz-calc__box biz-calc__box_form" id="sb-biz-form">
				<div class="biz-calc__copy">
					<h2>Получите расчёт под ваш заказ</h2>
					<p>Пришлите список позиций или опишите задачу — менеджер проверит наличие и пришлёт счёт. Работаем с 8:00 до 17:00.</p>
					<div class="biz-calc__contacts">
						<?php if ( $sb_phone ) { ?>
							<a href="tel:+<?php echo esc_attr( preg_replace( '/[^0-9]/', '', $sb_phone ) ); ?>"><?php echo esc_html( $sb_phone ); ?></a>
						<?php } ?>
						<?php if ( $sb_email ) { ?>
							<a class="biz-calc__mail" href="mailto:<?php echo esc_attr( $sb_email ); ?>"><?php echo esc_html( $sb_email ); ?></a>
						<?php } ?>
					</div>
				</div>
				<?php if ( $sb_form_id ) { ?>
					<div class="biz-form biz-form_side">
						<?php
						$sb_form_html = do_shortcode( '[contact-form-7 id="' . $sb_form_id . '" title="Заявка на опт"]' );
						if ( $sb_segment !== '' ) {
							$sb_opt       = '<option value="' . esc_attr( $sb_segment ) . '">';
							$sb_form_html = str_replace( $sb_opt, '<option value="' . esc_attr( $sb_segment ) . '" selected="selected">', $sb_form_html );
						}
						echo $sb_form_html;
						?>
					</div>
				<?php } ?>
			</div>
		</div>
	</section>

	<?php if ( $sb_siblings ) { ?>
	<section class="biz-section sb-others">
		<div class="container">
			<div class="biz-segments">
				<div class="biz-segments__label">Другие направления:</div>
				<div class="biz-segments__list">
					<?php foreach ( $sb_siblings as $sb_sib ) { ?>
						<?php
						$sb_sib_data = json_decode( (string) get_post_meta( $sb_sib->ID, 'sb_biz', true ), true );
						$sb_sib_chip = is_array( $sb_sib_data ) && ! empty( $sb_sib_data['chip'] ) ? $sb_sib_data['chip'] : get_the_title( $sb_sib );
						?>
						<a class="biz-chip" href="<?php echo esc_url( get_permalink( $sb_sib ) ); ?>"><?php echo esc_html( $sb_sib_chip ); ?></a>
					<?php } ?>
					<a class="biz-chip" href="<?php echo esc_url( $sb_parent ? get_permalink( $sb_parent ) : home_url( '/dlya-biznesa/' ) ); ?>">Все условия для бизнеса</a>
				</div>
			</div>
		</div>
	</section>
	<?php } ?>
</main>
<?php if ( $sb_faq_ld ) { ?>
<script type="application/ld+json"><?php echo wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $sb_faq_ld ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
<?php } ?>
<?php if ( $sb_segment ) { ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
	var v = <?php echo wp_json_encode( $sb_segment, JSON_UNESCAPED_UNICODE ); ?>;
	document.querySelectorAll('#sb-biz-form select[name="your-biz"]').forEach(function (s) {
		for (var i = 0; i < s.options.length; i++) {
			if (s.options[i].value === v || s.options[i].text === v) { s.selectedIndex = i; break; }
		}
	});
});
</script>
<?php } ?>
<?php
get_footer();
