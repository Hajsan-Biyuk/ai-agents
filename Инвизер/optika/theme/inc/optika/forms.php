<?php
/**
 * Оптика: форма заказа и форма «Не знаете, что выбрать?» на Contact Form 7.
 *
 * Товары и цвета подставляет js/optika.js. Contact Form 7 не принимает значения списков, которых нет
 * в шаблоне формы, поэтому видимые списки идут без отправки (имена с «_»), а выбор — в скрытых полях.
 *
 * @package maintheme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const OPTIKA_DELIVERY = 'Доставка по Крыму';

/** ID форм записывает установщик в опцию optika_forms: order — заказ, help — помощь с выбором. */
function optika_form_id( $name ) {
	$forms = (array) get_option( 'optika_forms' );
	return isset( $forms[ $name ] ) ? (int) $forms[ $name ] : 0;
}

/** Наша форма обрабатывается прямо сейчас? */
function optika_is_form( $name = '' ) {
	$form = function_exists( 'wpcf7_get_current_contact_form' ) ? wpcf7_get_current_contact_form() : null;
	$ids  = $name ? array( optika_form_id( $name ) ) : array( optika_form_id( 'order' ), optika_form_id( 'help' ) );
	return $form && in_array( (int) $form->id(), $ids, true );
}

add_action( 'wpcf7_init', 'optika_form_tag' );
function optika_form_tag() {
	wpcf7_add_form_tag( 'optika_order', 'optika_order_fields' );
}

/** Тег [optika_order]: товар, цвет, состав заказа, рецепт и способ получения. */
function optika_order_fields() {
	ob_start();
	get_template_part( 'template-parts/optika/order-fields' );
	return ob_get_clean();
}

/* Вёрстка наших форм задана целиком, лишние <p> и <br> не нужны. Письма остаются как у других форм. */
add_filter( 'wpcf7_autop_or_not', 'optika_form_autop', 10, 2 );
function optika_form_autop( $autop, $options = array() ) {
	return isset( $options['for'] ) && 'form' === $options['for'] && optika_is_form() ? false : $autop;
}

/* Подписи полей для уведомлений в MAX: кириллицу в параметрах тега Contact Form 7 не понимает. */
add_filter( 'wpcf7_form_tag', 'optika_form_labels' );
function optika_form_labels( $tag ) {
	$labels = array(
		'order-number'  => 'Номер заявки',
		'order-item'    => 'Товар',
		'order-article' => 'Артикул',
		'order-price'   => 'Цена на сайте',
		'order-color'   => 'Цвет оправы',
		'order-set'     => 'Состав заказа',
		'order-add'     => 'Добавить к заказу',
		'order-recipe'  => 'Рецепт на линзы',
		'order-get'     => 'Как получить',
		'order-city'    => 'Город или посёлок',
		'order-url'     => 'Карточка товара',
		'order-page'    => 'Страница',
	);
	if ( optika_is_form() ) {
		$labels += array(
			'your-name' => 'Имя',
			'your-tel'  => 'Телефон',
			'your-ip'   => 'IP клиента',
		);
	}
	if ( is_array( $tag ) && isset( $labels[ $tag['name'] ] ) ) {
		$tag['options'][] = 'label:' . $labels[ $tag['name'] ];
	}
	return $tag;
}

/* Текст кнопки «Перезвоните мне» клиника меняет в «Настройках оптики». */
add_filter( 'wpcf7_form_tag', 'optika_help_button' );
function optika_help_button( $tag ) {
	if ( is_array( $tag ) && 'submit' === $tag['type'] && optika_is_form( 'help' ) ) {
		$text = get_field( 'os_help_btn', 'option' );
		if ( $text ) {
			$tag['values'] = array( $text );
		}
	}
	return $tag;
}

/* Номер заявки и адрес страницы ставит сервер: значениям из браузера здесь верить нельзя. */
add_filter( 'wpcf7_posted_data', 'optika_posted_data' );
function optika_posted_data( $data ) {
	if ( optika_is_form() ) {
		$data['order-number'] = Optika_Source::number();
		$data['order-page']   = Optika_Source::page_url( wp_get_raw_referer() );
	}
	return $data;
}

/* Город обязателен только при доставке. */
add_filter( 'wpcf7_validate_text', 'optika_validate_city', 10, 2 );
function optika_validate_city( $result, $tag ) {
	if ( 'order-city' === $tag->name ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- отправку проверяет Contact Form 7.
		$get  = isset( $_POST['order-get'] ) ? sanitize_text_field( wp_unslash( $_POST['order-get'] ) ) : '';
		$city = isset( $_POST['order-city'] ) ? sanitize_text_field( wp_unslash( $_POST['order-city'] ) ) : '';
		// phpcs:enable
		if ( OPTIKA_DELIVERY === $get && '' === $city ) {
			$result->invalidate( $tag, 'Укажите город или посёлок' );
		}
	}
	return $result;
}

/* Текст при ошибке отправки клиника меняет в «Настройках оптики». */
add_filter( 'wpcf7_display_message', 'optika_fail_message', 10, 2 );
function optika_fail_message( $message, $status ) {
	if ( in_array( $status, array( 'mail_sent_ng', 'spam' ), true ) && optika_is_form() ) {
		$text = get_field( 'os_fail', 'option' );
		return $text ? $text : $message;
	}
	return $message;
}
