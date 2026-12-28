<?php
/**
 * Plugin Name: Тестовый сайт: предохранитель
 * Description: Только на rover-stone.sheer82.ru. Глушит письма, оплату и внешние отправки, закрывает сайт от индексации. На других доменах ничего не делает.
 */

if (!defined("ABSPATH")) {
    exit();
}

// Домен берём из базы, а не из запроса: файл безвреден, если тест перенесут на бой целиком.
if (
    "rover-stone.sheer82.ru" !== wp_parse_url(get_option("home"), PHP_URL_HOST)
) {
    return;
}

// Письмо «отправлено» для форм, но никуда не уходит.
add_filter("pre_wp_mail", "__return_true", 9999);

// wordpressnull.org — адрес, куда ходит установленный на бою Elementor Pro.
add_filter(
    "pre_http_request",
    function ($pre, $args, $url) {
        $host = (string) wp_parse_url($url, PHP_URL_HOST);
        if (
            preg_match(
                '/(^|\.)(wordpressnull\.org|telegram\.org|bitrix24\.(ru|com)|amocrm\.(ru|com)|paypal\.com|indexnow\.org)$/i',
                $host,
            )
        ) {
            return new WP_Error(
                "rs_test_guard",
                "Тестовый сайт: обращение к " . $host . " отключено.",
            );
        }
        return $pre;
    },
    9999,
    3,
);

add_filter(
    "woocommerce_available_payment_gateways",
    "__return_empty_array",
    9999,
);

add_filter("pre_option_blog_public", "__return_zero");
