<?php
/**
 * Plugin Name: Sabona — отложенная загрузка картинок
 * Description: Тема выводит фото из /wp-content/uploads/ (товары из импорта — оригиналы до 900 КБ) без loading="lazy". Первую такую картинку страницы (баннер главной, фото карточки, первый товар) не откладывает, на главной ставит ей fetchpriority="high" (баннер лёгкий; тяжёлым оригиналам товаров приоритет на медленном телефоне мешает стилям), остальным — loading="lazy". Где loading уже есть — не трогает. Фото галереи карточки товара не откладывает (миниатюра под фото иначе сдвигает вёрстку). Шаблоны темы не меняет.
 */

if (!defined("ABSPATH")) {
    exit();
}

function sabona_img_lazy($html, &$first = true, $keep = [], $high = false)
{
    $out = preg_replace_callback(
        "~<img\b[^>]*>~i",
        function ($m) use (&$first, $keep, $high) {
            $tag = $m[0];
            if (
                !preg_match(
                    "~\ssrc=[\"']([^\"']*/wp-content/uploads/[^\"']*)~i",
                    $tag,
                    $src,
                )
            ) {
                return $tag;
            }
            $was_first = $first;
            $first = false;
            if (preg_match("~\s(loading|fetchpriority)=~i", $tag)) {
                return $tag;
            }
            if (
                ($was_first && !$high) ||
                (!$was_first && in_array($src[1], $keep, true))
            ) {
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

// Адреса фото галереи карточки — так же, как их собирает woocommerce/single-product.php темы.
function sabona_img_lazy_gallery()
{
    if (!is_singular("product")) {
        return [];
    }
    $id = get_queried_object_id();
    $keep = [];
    $list = function_exists("get_field")
        ? (string) get_field("ссылка_на_изображения", $id)
        : "";
    foreach (explode(",", $list) as $f) {
        $keep[] =
            "/wp-content/uploads/wpallimport/files/" . str_replace(" ", "", $f);
    }
    $thumb = get_the_post_thumbnail_url($id);
    if ($thumb) {
        $keep[] = $thumb;
    }
    return $keep;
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
        $keep = sabona_img_lazy_gallery();
        $high = is_front_page();
        ob_start(function ($html) use (&$first, $keep, $high) {
            return sabona_img_lazy($html, $first, $keep, $high);
        });
    },
    1,
);
