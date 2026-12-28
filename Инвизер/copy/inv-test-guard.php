<?php
/**
 * Plugin Name: Тестовый сайт: предохранитель
 * Description: Только на invizer.sheer82.ru. Глушит письма, Telegram, MAX, Метрику и reCAPTCHA, закрывает сайт от индексации. На других доменах ничего не делает.
 */

if (!defined("ABSPATH")) {
    exit();
}

// Домен берём из базы, а не из запроса: файл безвреден, если тест перенесут на бой целиком.
if (
    "invizer.sheer82.ru" !== wp_parse_url(get_option("home"), PHP_URL_HOST)
) {
    return;
}

// Письмо «отправлено» для форм, но никуда не уходит.
add_filter("pre_wp_mail", "__return_true", 9999);

// Наружу можно только на wordpress.org и на себя: MAX, Telegram, IndexNow, облако Clearfy с теста недоступны.
add_filter(
    "pre_http_request",
    function ($pre, $args, $url) {
        $host = (string) wp_parse_url($url, PHP_URL_HOST);
        if (
            preg_match(
                '/^(invizer\.sheer82\.ru|([a-z0-9-]+\.)*wordpress\.org)$/i',
                $host,
            )
        ) {
            return $pre;
        }
        return new WP_Error(
            "inv_test_guard",
            "Тестовый сайт: обращение к " . $host . " отключено.",
        );
    },
    9999,
    3,
);

add_filter("pre_option_blog_public", "__return_zero");
add_filter("wp_headers", function ($headers) {
    $headers["X-Robots-Tag"] = "noindex, nofollow";
    return $headers;
});

// Ключ reCAPTCHA выписан на домен боя: на тесте капча даёт «неверный домен», и формы не отправляются.
add_action(
    "init",
    function () {
        remove_action(
            "wp_enqueue_scripts",
            "wpcf7_recaptcha_enqueue_scripts",
            20,
        );
        remove_filter(
            "wpcf7_form_hidden_fields",
            "wpcf7_recaptcha_add_hidden_fields",
            100,
        );
        remove_filter("wpcf7_spam", "wpcf7_recaptcha_verify_response", 9);
    },
    999,
);

/** Тема — точная копия боя, поэтому Метрику и зашитые в неё адреса боя правим в готовой странице. */
function inv_test_guard_html($html)
{
    $pos = 0;
    while (false !== ($pos = stripos($html, "mc.yandex.", $pos))) {
        $back = $pos - strlen($html);
        $start = max(
            (int) strripos($html, "<script", $back),
            (int) strripos($html, "<noscript", $back),
        );
        $close =
            0 === strncasecmp(substr($html, $start, 9), "<noscript", 9)
                ? "</noscript>"
                : "</script>";
        $end = stripos($html, $close, $start);
        if (!$start || false === $end || $end < $pos) {
            $pos += 10;
            continue;
        }
        $html =
            substr($html, 0, $start) . substr($html, $end + strlen($close));
        $pos = $start;
    }
    // http:// — в manifest.json конвертера картинок часть адресов без s
    return str_replace(
        ["https://invizer.ru", "http://invizer.ru"],
        "https://invizer.sheer82.ru",
        $html,
    );
}

// Раньше кеша страниц (mo3g…), чтобы правка попадала и на страницы из кеша.
add_action(
    "template_redirect",
    function () {
        ob_start("inv_test_guard_html");
    },
    PHP_INT_MIN,
);

// Ссылки на бой, которые подставляет скрипт квиза.
add_action("wp_footer", function () {
    echo '<script>document.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest("a[href]");if(a&&a.hostname==="invizer"+".ru"){a.hostname=location.hostname}},true)</script>';
});
