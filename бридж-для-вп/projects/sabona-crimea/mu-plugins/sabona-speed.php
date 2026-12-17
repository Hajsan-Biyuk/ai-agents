<?php
/**
 * Plugin Name: Sabona — скорость: фоновые запросы
 * Description: Убирает запросы к серверу, которые страница шлёт при каждой загрузке: CF7 refill и schema, отзывы вне карточки, боковую корзину у гостей без корзины.
 * Version: 1.0.0
 */

if (!defined("ABSPATH")) {
    exit();
}

final class Sabona_Speed
{
    /** ID форм CF7, выведенных на странице. */
    private static $forms = [];

    public static function init()
    {
        add_action("wpcf7_enqueue_scripts", [__CLASS__, "cf7_no_refill"]);
        add_filter("wpcf7_form_hidden_fields", [__CLASS__, "collect_form"]);
        // До wp_print_footer_scripts (20): CF7 index.js должен увидеть подмену fetch.
        add_action("wp_footer", [__CLASS__, "cf7_schemas"], 1);
        add_action("wp_enqueue_scripts", [__CLASS__, "scripts"], 100);
    }

    /**
     * refill обновляет только quiz/captcha, их в формах нет (reCAPTCHA v3).
     * CF7 шлёт его на каждую форму, потому что в wp-config включён WP_CACHE.
     */
    public static function cf7_no_refill()
    {
        wp_add_inline_script(
            "contact-form-7",
            "if (typeof wpcf7 === 'object') { wpcf7.cached = 0; }",
            "before",
        );
    }

    public static function collect_form($fields)
    {
        if (class_exists("WPCF7_ContactForm")) {
            $cf = WPCF7_ContactForm::get_current();
            if ($cf) {
                self::$forms[(int) $cf->id()] = true;
            }
        }
        return $fields;
    }

    /**
     * Правила проверки форм кладём в страницу и отдаём их вместо запроса
     * /contact-forms/{id}/feedback/schema. Нет правил для формы — запрос уходит как раньше.
     */
    public static function cf7_schemas()
    {
        if (!self::$forms || !function_exists("wpcf7_contact_form")) {
            return;
        }
        $schemas = [];
        foreach (array_keys(self::$forms) as $id) {
            $cf = wpcf7_contact_form($id);
            $schema = $cf ? $cf->get_schema() : null;
            if ($schema) {
                $schemas[$id] = $schema->to_array();
            }
        }
        if (!$schemas) {
            return;
        }
        $json = wp_json_encode(
            $schemas,
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP,
        );
        echo "<script id=\"sabona-cf7-schemas\">(function(S){var f=window.fetch;if(!f||!window.Response){return;}window.fetch=function(i,o){var u=typeof i==='string'?i:(i&&i.url)||'';var m=/contact-form-7\\/v1\\/contact-forms\\/(\\d+)\\/feedback\\/schema/.exec(u);if(m&&S[m[1]]&&(!o||!o.method||o.method==='GET')){return Promise.resolve(new Response(JSON.stringify(S[m[1]]),{status:200,headers:{'Content-Type':'application/json'}}));}return f.apply(window,arguments);};})(" .
            $json .
            ");</script>\n";
    }

    public static function scripts()
    {
        // Отзывы грузятся AJAX-ом на каждой странице, а блок #reviewsList есть только в карточке товара.
        if (wp_script_is("advanced-reviews-script", "registered")) {
            wp_add_inline_script(
                "advanced-reviews-script",
                "(function(){var o=window.loadReviews;if(typeof o==='function'){window.loadReviews=function(){if(document.getElementById('reviewsList')){return o.apply(this,arguments);}};}})();",
                "after",
            );
        }
        // Пустую корзину не запрашиваем при каждой загрузке: подтянется при открытии.
        if (wp_script_is("xoo-wsc-main-js", "registered")) {
            wp_add_inline_script(
                "xoo-wsc-main-js",
                "if(window.xoo_wsc_params&&xoo_wsc_params.fetchCart==='page_load'&&!/(^|;\\s*)woocommerce_items_in_cart=/.test(document.cookie)){xoo_wsc_params.fetchCart='cart_open';}",
                "before",
            );
        }
    }
}

Sabona_Speed::init();
