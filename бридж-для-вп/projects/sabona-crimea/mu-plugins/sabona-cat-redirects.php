<?php
/**
 * Plugin Name: Sabona — 301 со старых дублей категорий
 * Description: Дубли категорий из импорта июля 2026 удалены 17.12.2026. Их адреса (/catalogs/…-2/) ведут 301 на настоящие категории.
 */

if (!defined("ABSPATH")) {
    exit();
}

function sabona_cat_redirect_target($path)
{
    if (
        !preg_match(
            '#^/catalogs/(?:[^/]+/)*?([^/]+)/?(?:page/\d+/?)?$#',
            (string) $path,
            $m,
        )
    ) {
        return 0;
    }
    $map = [
        "hranenie-2" => 412, // Хранение → Пластиковые изделия для хранения
        "korziny-hranenie-2" => 413, // Корзины → Корзины
        "etazherki-hranenie-2" => 414, // Этажерки → Этажерки
        "blisternaya-upakovka-2" => 416, // Блистерная упаковка → Блистерная упаковка
        "mebelnaya-i-dvernaya-furnitura-2" => 449, // Мебельная и дверная фурнитура → Мебельная и дверная фурнитура
        "pakety-plenka-2" => 425, // Пакеты, пленка → Пакеты, пленка
        "dlya-kuhni-2" => 418, // Для кухни → Пластиковые изделия для кухни
        "miski-plastikovye-dlya-kuhni-2" => 421, // Миски пластиковые → Миски пластиковые
        "konteynery-dlya-svch-dlya-kuhni-2" => 419, // Контейнеры для свч → Контейнеры для свч
        "konteynery-dlya-produktov-dlya-kuhni-2" => 422, // Контейнеры для продуктов → Контейнеры для продуктов
        "dlya-vannoy-2" => 420, // Для ванной → Пластиковые изделия для ванной
        "aksessuary-dlya-kuhni-2" => 423, // Аксессуары → Аксессуары
        "korobki-i-yaschiki-hranenie-2" => 417, // Коробки и ящики → Коробки, ящики и контейнеры для хранения
        "vedra-hranenie-2" => 426, // Ведра → Ведра
        "veshalki-hranenie-2" => 435, // Вешалки → Вешалки
        "dlya-zhivotnyh-2" => 428, // Для животных → Пластиковые изделия для животных
        "lotki-dlya-priborov-dlya-kuhni-2" => 429, // Лотки для приборов → Лотки для приборов
        "bumazhnaya-upakovka-2" => 424, // Бумажная упаковка → Бумажная упаковка
        "aksessuary-dlya-kuhni-3" => 451, // Аксессуары для кухни → Аксессуары для кухни
        "plastikovye-tarelki-stakany-i-pribory-2" => 434, // Пластиковые тарелки, стаканы и приборы → Пластиковые тарелки, стаканы и приборы
        "tarelki-dlya-kuhni-2" => 437, // Тарелки → Тарелки
        "sushilki-dlya-posudy-dlya-kuhni-2" => 430, // Сушилки для посуды → Сушилки для посуды
        "folga-plyonka-pergament-2" => 441, // Фольга, плёнка, пергамент → Фольга, плёнка, пергамент
        "aksessuary-dlya-vannoy-komnaty-2" => 452, // Аксессуары для ванной комнаты → Аксессуары для ванной комнаты
        "dlya-detey-2" => 427, // Для детей → Пластиковые изделия для детей
        "kruzhki-dlya-kuhni-2" => 431, // Кружки → Кружки
        "kuvshiny-dlya-kuhni-2" => 432, // Кувшины → Кувшины
        "meshki-dlya-musora-2" => 442, // Мешки для мусора → Мешки и пакеты для мусора
        "nabory-2" => 446, // Наборы → Наборы одноразовой посуды
        "laminirovannye-pakety-2" => 440, // Ламинированные пакеты → Ламинированные пакеты
        "pakety-iz-kraftovoy-bumagi-2" => 445, // Пакеты из крафтовой бумаги → Пакеты из крафтовой бумаги
        "eko-posuda-2" => 455, // ЭКО посуда → ЭКО посуда
        "perchatki-2" => 454, // Перчатки → Перчатки
    ];
    return $map[$m[1]] ?? 0;
}

add_action(
    "template_redirect",
    function () {
        if (!is_404()) {
            return;
        }
        $term_id = sabona_cat_redirect_target(
            parse_url($_SERVER["REQUEST_URI"] ?? "", PHP_URL_PATH),
        );
        if (!$term_id) {
            return;
        }
        $link = get_term_link($term_id, "product_cat");
        if (is_wp_error($link)) {
            return;
        }
        wp_safe_redirect($link, 301);
        exit();
    },
    1,
);
