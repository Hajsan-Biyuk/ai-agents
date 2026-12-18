<?php
/**
 * Plugin Name: Sabona — отложенная загрузка картинок
 * Description: Тема выводит фото из /wp-content/uploads/ (товары из импорта — оригиналы до 900 КБ) без loading="lazy". Первой такой картинке страницы (баннер главной, фото карточки, первый товар) ставит fetchpriority="high", остальным — loading="lazy". Где loading уже есть — не трогает. Шаблоны темы не меняет.
 */

if (!defined("ABSPATH")) {
    exit();
}

function sabona_img_lazy($html, &$first = true)
{
    $out = preg_replace_callback(
        "~<img\b[^>]*>~i",
        function ($m) use (&$first) {
            $tag = $m[0];
            if (
                !preg_match("~\ssrc=[\"'][^\"']*/wp-content/uploads/~i", $tag)
            ) {
                return $tag;
            }
            $was_first = $first;
            $first = false;
            if (preg_match("~\s(loading|fetchpriority)=~i", $tag)) {
                return $tag;
            }
            $attr = $was_first ? 'fetchpriority="high"' : 'loading="lazy"';
            return preg_replace("~^<img\b~i", "<img " . $attr, $tag, 1);
        },
        (string) $html,
    );
    // Ошибка PCRE — отдаём страницу как есть, а не пустую.
    return $out === null ? $html : $out;
}

add_action(
    "template_redirect",
    function () {
        if (
            is_admin() ||
            wp_doing_ajax() ||
            is_feed() ||
            (defined("REST_REQUEST") && REST_REQUEST)
        ) {
            return;
        }
        $first = true;
        ob_start(function ($html) use (&$first) {
            return sabona_img_lazy($html, $first);
        });
    },
    1,
);
