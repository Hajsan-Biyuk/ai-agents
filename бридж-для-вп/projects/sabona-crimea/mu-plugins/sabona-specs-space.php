<?php
/**
 * Plugin Name: Sabona — пробел после подписи в характеристиках
 * Description: В тексте товаров «<strong>Размер:</strong>500 мл» без пробела (так пишут импорт и перенос 18.12.2026). При выводе карточки ставит пробел после «:</strong>», если его нет. Данные в базе не меняет.
 */

if (!defined("ABSPATH")) {
    exit();
}

function sabona_specs_space($html)
{
    // Пробел, &nbsp; и тег после подписи не трогаем.
    return preg_replace(
        "~:</strong>(?![\s<]|&nbsp;|&#160;)~u",
        ":</strong> ",
        (string) $html,
    );
}

add_filter(
    "the_content",
    function ($html) {
        return get_post_type() === "product"
            ? sabona_specs_space($html)
            : $html;
    },
    20,
);
