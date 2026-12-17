<?php
/**
 * Plugin Name: Sabona — скорость: фоновые запросы и кеш страниц
 * Description: Убирает запросы к серверу, которые страница шлёт при каждой загрузке (CF7 refill и schema, отзывы вне карточки, корзина у гостей без корзины). Готовит страницы к WP Super Cache: персональное (избранное, «Ранее смотрели», корзина) — в браузере, персональные страницы не кешируются.
 * Version: 1.1.0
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
        add_action("template_redirect", [__CLASS__, "no_cache"], 0);
        // После скриптов подвала (20): нужен jQuery темы.
        add_action("wp_footer", [__CLASS__, "personal_js"], 100);
        add_action("wp_ajax_sabona_viewed", [__CLASS__, "viewed"]);
        add_action("wp_ajax_nopriv_sabona_viewed", [__CLASS__, "viewed"]);
        add_action("rest_api_init", [__CLASS__, "routes"]);
    }

    /**
     * Страница, собранная для этого посетителя, не должна попасть в кеш:
     * в ней его корзина (Side Cart), его избранное или это /izbrannoe/.
     */
    public static function no_cache()
    {
        if (defined("DONOTCACHEPAGE")) {
            return;
        }
        $personal =
            isset($_REQUEST["add-to-cart"]) ||
            !empty($_COOKIE["woocommerce_items_in_cart"]) ||
            is_page("izbrannoe");
        foreach (array_keys($_COOKIE) as $name) {
            if (strpos((string) $name, "wp_woocommerce_session_") === 0) {
                $personal = true;
            }
        }
        if (!$personal && function_exists("sabona_user_favorite_ids")) {
            $personal = (bool) sabona_user_favorite_ids();
        }
        if ($personal) {
            define("DONOTCACHEPAGE", true);
        }
    }

    /** Блок «Ранее смотрели» для карточки товара: та же разметка, что была в single-product.php. */
    public static function viewed()
    {
        $raw = isset($_GET["ids"]) ? (string) wp_unslash($_GET["ids"]) : "";
        $ids = array_slice(
            array_values(
                array_unique(
                    array_filter(array_map("absint", explode(",", $raw))),
                ),
            ),
            0,
            12,
        );
        if (!$ids || !function_exists("wc_get_product")) {
            wp_send_json_success(["html" => ""]);
        }
        $q = new WP_Query([
            "post_type" => "product",
            // В admin-ajax is_admin() = true, без статуса WP_Query отдаст и черновики.
            "post_status" => "publish",
            "post__in" => $ids,
            "posts_per_page" => 4,
            "no_found_rows" => true,
            "ignore_sticky_posts" => true,
            "orderby" => "post__in",
        ]);
        ob_start();
        if ($q->have_posts()) {
            echo '<section class="recommendations viewed-products"><div class="container"><div class="title-section">Ранее смотрели</div><ul class="slider-catalog">';
            while ($q->have_posts()) {
                $q->the_post();
                $GLOBALS["product"] = wc_get_product(get_the_ID());
                echo "<li>";
                include get_template_directory() .
                    "/woocommerce/sect_prod-woo.php";
                echo "</li>";
            }
            echo "</ul></div></section>";
        }
        wp_reset_postdata();
        wp_send_json_success(["html" => ob_get_clean()]);
    }

    /** Избранное и «Ранее смотрели» в браузере: страница из кеша одинакова для всех. */
    public static function personal_js()
    {
        $ajax = wp_json_encode(admin_url("admin-ajax.php")); ?>
<script id="sabona-personal">
(function ($) {
	if (!$) { return; }
	function cookie(name) {
		var m = document.cookie.match(new RegExp('(?:^|;\\s*)' + name + '=([^;]*)'));
		return m ? m[1] : '';
	}
	function favIds() {
		var list = window.Favorites && Favorites.userFavorites;
		if (!list) {
			try { list = JSON.parse(decodeURIComponent(cookie('simplefavorites').replace(/\+/g, ' ')) || '[]'); } catch (e) { list = []; }
		}
		for (var i = 0; i < list.length; i++) {
			if (+list[i].site_id !== 1) { continue; }
			// В cookie posts — массив ID, в ответе favorites_array — объект {ID: {...}}.
			var posts = list[i].posts || [];
			return $.isArray(posts) ? $.map(posts, Number) : $.map(posts, function (v, k) { return +k; });
		}
		return [];
	}
	function syncCount() { $('.btn-header__value').text(favIds().length); }
	function syncButtons() {
		var ids = favIds();
		$('.btn-like').each(function () {
			var $b = $(this).find('.simplefavorite-button');
			if (!$b.length || $b.hasClass('loading')) { return; }
			var on = $.inArray(+$b.attr('data-postid'), ids) > -1;
			$(this).toggleClass('active', on);
			$b.toggleClass('active', on);
		});
	}
	function sync() { syncCount(); syncButtons(); }
	$(sync);
	$(document).on('favorites-user-favorites-loaded favorites-updated-single favorites-cleared', sync);
	// common.js через 1 с после клика считает счётчик по сердечкам этой страницы — возвращаем полный.
	$(document).on('click', '.btn-like', function () { setTimeout(syncCount, 1100); });

	// В ready, после common.js: его $('.slider-catalog').slick() не должен застать наш блок.
	$(function () {
	var $v = $('#sabona-viewed');
	var pid = String(parseInt($v.attr('data-product-id'), 10) || '');
	if (!pid) { return; }
	var seen = $.grep(decodeURIComponent(cookie('woocommerce_recently_viewed')).split('|'), function (x) { return /^\d+$/.test(x) && x !== pid; });
	// Как my_track_product_view в functions.php: текущий в начало, не больше 30. На странице из кеша PHP не работает.
	document.cookie = 'woocommerce_recently_viewed=' + encodeURIComponent([pid].concat(seen).slice(0, 30).join('|')) + '; path=/; SameSite=Lax';
	if (!seen.length) { return; }
	$.get(<?php echo $ajax; ?>, { action: 'sabona_viewed', ids: seen.slice(0, 12).join(',') }, function (r) {
		if (!r || !r.success || !r.data.html || $v.children().length) { return; }
		$v.html(r.data.html);
		// common.js выравнивает названия всех карточек страницы по самому высокому — берём ту же высоту.
		var $t = $v.find('.item-catalog__title'), h = $('.item-catalog__title').not($t).first().height() || 0;
		$t.each(function () { h = Math.max(h, $(this).height()); }).height(h);
		// «−/+» как в common.js: границы min/max, «−» неактивна на минимуме.
		function qty($w, delta) {
			var $i = $w.find('.input-text.qty');
			var min = parseInt($i.attr('min'), 10) || 1, max = parseInt($i.attr('max'), 10) || 999999, step = parseInt($i.attr('step'), 10) || 1;
			var val = Math.max(min, Math.min(max, (parseInt($i.val(), 10) || min) + delta * step));
			$i.val(val);
			$w.find('.quantity-minus').prop('disabled', val <= min);
			$w.find('.quantity-plus').prop('disabled', max !== 999999 && val >= max);
		}
		$v.find('.quantity-wrapper').each(function () { qty($(this), 0); });
		$v.on('click', '.quantity-minus, .quantity-plus', function () {
			qty($(this).closest('.quantity-wrapper'), $(this).hasClass('quantity-plus') ? 1 : -1);
		});
		syncButtons();
		if ($.fn.slick) {
			// Те же настройки, что у .slider-catalog в common.js.
			$v.find('.slider-catalog').not('.slick-initialized').slick({
				arrows: true, dots: false, infinite: true, touchThreshold: 1000, slidesToShow: 4, slidesToScroll: 1,
				prevArrow: '<div class="slick-prev slick-arrow"><i class="fal fa-chevron-left"></i><div/>',
				nextArrow: '<div class="slick-next slick-arrow"><i class="fal fa-chevron-right"></i><div/>',
				responsive: [
					{ breakpoint: 992, settings: { slidesToShow: 3, dots: true, arrows: false } },
					{ breakpoint: 768, settings: { slidesToShow: 2, dots: true, arrows: false } },
					{ breakpoint: 480, settings: { slidesToShow: 1, dots: true, arrows: false } }
				]
			});
		}
	});
	});
})(window.jQuery);
</script>
<?php
    }

    /** sabona-speed/v1/cache {action: status|enable|disable|clear} — WP Super Cache по ключу бриджа. */
    public static function routes()
    {
        register_rest_route("sabona-speed/v1", "/cache", [
            "methods" => "POST",
            "callback" => [__CLASS__, "cache"],
            "permission_callback" => function ($r) {
                return class_exists("SEO_Agent_Bridge_Auth") &&
                    SEO_Agent_Bridge_Auth::check_permission($r);
            },
        ]);
    }

    public static function cache(WP_REST_Request $r)
    {
        $action = (string) $r["action"];
        $fn = [
            "enable" => "wp_cache_enable",
            "disable" => "wp_cache_disable",
            "clear" => "wp_cache_clear_cache",
        ];
        if (isset($fn[$action])) {
            if (!function_exists($fn[$action])) {
                return new WP_Error("no_wpsc", "WP Super Cache не загружен", [
                    "status" => 500,
                ]);
            }
            call_user_func($fn[$action]);
        } elseif ($action !== "status") {
            return new WP_Error("bad_action", "status|enable|disable|clear", [
                "status" => 400,
            ]);
        }
        $dir = isset($GLOBALS["cache_path"])
            ? $GLOBALS["cache_path"] . "supercache/"
            : "";
        $files = 0;
        if ($dir && is_dir($dir)) {
            foreach (
                new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator(
                        $dir,
                        FilesystemIterator::SKIP_DOTS,
                    ),
                )
                as $f
            ) {
                $files += substr($f->getFilename(), -5) === ".html" ? 1 : 0;
            }
        }
        return [
            "action" => $action,
            "cache_enabled" => !empty($GLOBALS["cache_enabled"]),
            "super_cache_enabled" => !empty($GLOBALS["super_cache_enabled"]),
            "html_files" => $files,
        ];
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
