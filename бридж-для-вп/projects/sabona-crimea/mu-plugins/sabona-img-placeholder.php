<?php
/**
 * Plugin Name: Sabona — заглушка вместо отсутствующих фото (временно)
 * Description: У ~357 товаров в ACF «ссылка_на_изображения» имя файла, которого нет в uploads/wpallimport/files (18.12.2026, ждём фото от клиента). Если файла нет — src/href ведут на заглушку WooCommerce вместо битой картинки. Файл появится — покажется он (после сброса кеша страниц). Убрать, когда клиент загрузит фото.
 */

if (!defined("ABSPATH")) {
    exit();
}

function sabona_img_placeholder($html, callable $exists, $placeholder)
{
    $out = preg_replace_callback(
        "~\b(src|href)=([\"'])((?:https?://[^/\"']+)?/wp-content/uploads/wpallimport/files/([^\"'/]+))\\2~i",
        function ($m) use ($exists, $placeholder) {
            return $exists(rawurldecode($m[4]))
                ? $m[0]
                : $m[1] . "=" . $m[2] . $placeholder . $m[2];
        },
        (string) $html,
    );
    return $out === null ? $html : $out;
}

add_action(
    "template_redirect",
    function () {
        if (
            is_admin() ||
            wp_doing_ajax() ||
            is_feed() ||
            (defined("REST_REQUEST") && REST_REQUEST) ||
            !function_exists("wc_placeholder_img_src")
        ) {
            return;
        }
        $dir = WP_CONTENT_DIR . "/uploads/wpallimport/files/";
        $placeholder = esc_url(wc_placeholder_img_src("woocommerce_single"));
        $seen = [];
        $exists = function ($name) use ($dir, &$seen) {
            if (!isset($seen[$name])) {
                $seen[$name] = is_file($dir . $name);
            }
            return $seen[$name];
        };
        // Приоритет 0: буфер внешний, срабатывает после sabona-img-lazy (тот сверяет исходные адреса галереи).
        ob_start(function ($html) use ($exists, $placeholder) {
            return sabona_img_placeholder($html, $exists, $placeholder);
        });
    },
    0,
);
