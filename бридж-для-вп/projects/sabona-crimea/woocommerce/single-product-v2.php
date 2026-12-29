<?php
// Карточка v2 (дизайн-система tv, как макет test_tovar). Подключается из single-product.php только для test_tovar и ?card=v2.
global $product;
$terms = get_the_terms($product->get_id(), 'product_cat');
$url = ((!empty($_SERVER['HTTPS'])) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];

// === КАРТОЧКА v2: характеристики таблицей и описание из переменных ===
if ( ! function_exists( 'sbc_parse_specs' ) ) {
	/** Разбирает <p><strong>Название:</strong> значение</p> из контента товара в пары [название, значение]. */
	function sbc_parse_specs( $html ) {
		$rows = array();
		if ( ! $html ) {
			return $rows;
		}
		$html = preg_replace( '/\s+/u', ' ', str_replace( '&nbsp;', ' ', $html ) );
		if ( preg_match_all( '/<p>\s*<strong>\s*([^:<]+?)\s*:\s*<\/strong>\s*([^<]*?)\s*<\/p>/iu', $html, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $r ) {
				$name  = trim( html_entity_decode( $r[1], ENT_QUOTES, 'UTF-8' ) );
				$value = trim( html_entity_decode( $r[2], ENT_QUOTES, 'UTF-8' ) );
				if ( $name !== '' && $value !== '' && ! isset( $rows[ $name ] ) ) {
					$rows[ $name ] = $value;
				}
			}
		}
		return $rows;
	}
}
if ( ! function_exists( 'sbc_clean_title' ) ) {
	/** Название без хвоста с кодом поставщика: «… 4354400» → «…». */
	function sbc_clean_title( $title ) {
		$t = trim( preg_replace( '/\s+[0-9][0-9\-\/]{4,}(\s.*)?$/u', '', $title ) );
		return mb_strlen( $t ) >= 8 ? $t : $title;
	}
}
if ( ! function_exists( 'sbc_material_gen' ) ) {
	/** Материал в родительном падеже для оборота «из …»; неизвестный материал — null. */
	function sbc_material_gen( $m ) {
		$m   = mb_strtolower( trim( $m ), 'UTF-8' );
		$map = array(
			'полипропилен' => 'полипропилена', 'полистирол' => 'полистирола', 'полиэтилен' => 'полиэтилена',
			'пэт' => 'ПЭТ', 'пластик' => 'пластика', 'бумага' => 'бумаги', 'картон' => 'картона',
			'гофрокартон' => 'гофрокартона', 'алюминий' => 'алюминия', 'фольга' => 'фольги', 'стекло' => 'стекла',
			'дерево' => 'дерева', 'целлюлоза' => 'целлюлозы', 'крафт-бумага' => 'крафт-бумаги', 'пвд' => 'ПВД', 'пнд' => 'ПНД',
		);
		return isset( $map[ $m ] ) ? $map[ $m ] : null;
	}
}
if ( ! function_exists( 'sbc_intro_text' ) ) {
	/** Описание из характеристик. Берём только то, что есть в карточке: нет поля — нет фразы. */
	function sbc_intro_text( $title, $s ) {
		$g   = function ( $k ) use ( $s ) {
			return isset( $s[ $k ] ) ? trim( $s[ $k ] ) : '';
		};
		$low = function ( $v ) {
			return mb_strtolower( $v, 'UTF-8' );
		};
		$head = sbc_clean_title( $title );
		$use  = $low( $g( 'Тип использования' ) );
		$mat  = $g( 'Материал' );
		$gen  = $mat ? sbc_material_gen( $mat ) : null;
		$dim  = $g( 'Габариты' ) ?: $g( 'Размер' );
		$vol  = $g( 'Объем' ) ? str_replace( '.', ',', $low( $g( 'Объем' ) ) ) : '';

		// 1. Что это и из чего
		$s1 = $head;
		$adj = ( $use === 'многоразовый' ) ? 'многоразовое изделие' : ( ( $use === 'одноразовый' ) ? 'одноразовое изделие' : '' );
		if ( $adj && $gen ) {
			$s1 .= ' — ' . $adj . ' из ' . $gen;
		} elseif ( $gen ) {
			$s1 .= ' — изделие из ' . $gen;
		} elseif ( $adj ) {
			$s1 .= ' — ' . $adj;
		} elseif ( $mat ) {
			$s1 .= ' (материал — ' . $low( $mat ) . ')';
		}
		$s1 .= '.';
		$out = array( $s1 );

		// 2. Размеры
		$p = array();
		if ( $dim ) {
			$p[] = 'габариты ' . $dim . ( preg_match( '/(мм|см|м)\s*$/u', $dim ) ? '' : ' мм' );
		}
		if ( $vol ) {
			$p[] = 'объём ' . $vol;
		}
		if ( $p ) {
			$out[] = ucfirst_mb( implode( ', ', $p ) ) . '.';
		}

		// 3. Применение и упаковка
		if ( $g( 'Совместимость с СВЧ' ) && preg_match( '/^да/iu', $g( 'Совместимость с СВЧ' ) ) ) {
			$out[] = 'Подходит для микроволновой печи.';
		}
		$q = array();
		if ( $g( 'Количество в упаковке' ) ) {
			$q[] = 'в упаковке ' . $g( 'Количество в упаковке' ) . ' шт.';
		}
		if ( $g( 'Цвет' ) ) {
			$q[] = 'цвет — ' . $low( $g( 'Цвет' ) );
		}
		if ( $q ) {
			$out[] = ucfirst_mb( implode( ', ', $q ) ) . ( substr( end( $q ), -1 ) === '.' ? '' : '.' );
		}
		if ( $g( 'Серия' ) ) {
			$out[] = 'Серия «' . $g( 'Серия' ) . '».';
		}
		return implode( ' ', $out );
	}
}
if ( ! function_exists( 'ucfirst_mb' ) ) {
	function ucfirst_mb( $s ) {
		return mb_strtoupper( mb_substr( $s, 0, 1, 'UTF-8' ), 'UTF-8' ) . mb_substr( $s, 1, null, 'UTF-8' );
	}
}

// === ФУНКЦИЯ ДЛЯ ПАРСИНГА ХАРАКТЕРИСТИК ИЗ HTML КОНТЕНТА ===
if ( ! function_exists( 'extract_specs_from_html' ) ) {
function extract_specs_from_html($html_content) {
    $specs = [];

    // Удаляем лишние пробелы и переносы
    $html_content = preg_replace('/\s+/', ' ', $html_content);

    // Ищем паттерн: <p><strong>Название:</strong>Значение</p>
    // или <p><strong>Название:</strong> Значение</p>
    if (preg_match_all('/<p>\s*<strong>([^:]+):<\/strong>\s*([^<]+)<\/p>/i', $html_content, $matches)) {
        for ($i = 0; $i < count($matches[0]); $i++) {
            $name = trim($matches[1][$i]);
            $value = trim($matches[2][$i]);

            if (!empty($name) && !empty($value)) {
                $specs[] = [
                    "@type" => "PropertyValue",
                    "name" => $name,
                    "value" => $value
                ];
            }
        }
    }

    return $specs;
}
}

// === МИКРОРАЗМЕТКА JSON-LD ===

// Получение базовых данных
$title = get_the_title();
$description = get_field('описание') ?: get_the_excerpt();
$image_url = get_the_post_thumbnail_url() ?: '';
$sku = get_field('артикул');
$currency = 'RUB';

// Получаем цены
$sale_price = $product->get_sale_price();
$regular_price = $product->get_regular_price();
$price = !empty($sale_price) ? $sale_price : $regular_price;

// Определяем статус наличия
$availability_map = [
    'instock' => 'https://schema.org/InStock',
    'onbackorder' => 'https://schema.org/BackOrder',
    'outofstock' => 'https://schema.org/OutOfStock'
];
$availability = $availability_map[$product->stock_status] ?? 'https://schema.org/OutOfStock';

// Собираем характеристики в массив
$specs = [];

// === 1. АРТИКУЛ ===
if (!empty($sku)) {
    $specs[] = [
        "@type" => "PropertyValue",
        "name" => "Артикул",
        "value" => $sku
    ];
}

// === 2. СТАТУС НАЛИЧИЯ ===
$status_text = '';
if ($product->stock_status == 'instock') {
    $status_text = 'В наличии';
} elseif ($product->stock_status == 'onbackorder') {
    $status_text = 'Предзаказ';
} else {
    $status_text = 'Нет в наличии';
}

$specs[] = [
    "@type" => "PropertyValue",
    "name" => "Статус наличия",
    "value" => $status_text
];

// === 3. ПАРСИМ ХАРАКТЕРИСТИКИ ИЗ КОНТЕНТА ===
$content_html = get_the_content();
if (!empty($content_html)) {
    $parsed_specs = extract_specs_from_html($content_html);
    $specs = array_merge($specs, $parsed_specs);
}

// === 4. ХАРАКТЕРИСТИКИ ИЗ WooCommerce АТРИБУТОВ ===
$attributes = $product->get_attributes();
if (!empty($attributes)) {
    foreach ($attributes as $attribute_name => $attribute) {
        if ($attribute->is_visible()) {
            $attribute_label = wc_attribute_label($attribute_name);
            $attribute_value = $product->get_attribute($attribute_name);

            if (!empty($attribute_value)) {
                // Проверяем, чтобы не дублировать уже добавленные характеристики
                $already_exists = false;
                foreach ($specs as $spec) {
                    if ($spec['name'] === $attribute_label) {
                        $already_exists = true;
                        break;
                    }
                }

                if (!$already_exists) {
                    $specs[] = [
                        "@type" => "PropertyValue",
                        "name" => $attribute_label,
                        "value" => (string)$attribute_value
                    ];
                }
            }
        }
    }
}

// === 5. ОСНОВНАЯ СТРУКТУРА JSON-LD ===
$json_ld = [
    "@context" => "https://schema.org/",
    "@type" => "Product",
    "name" => $title,
    "image" => !empty($image_url) ? [$image_url] : [],
    "description" => wp_strip_all_tags($description),
    "sku" => $sku,
    "offers" => [
        "@type" => "Offer",
        "url" => get_permalink(),
        "priceCurrency" => $currency,
        "availability" => $availability,
        "itemCondition" => "https://schema.org/NewCondition"
    ]
];

// Добавляем цену если есть
if (!empty($price)) {
    $json_ld["offers"]["price"] = (string)$price;
}

// Добавляем информацию о скидке если есть акционная цена
if (!empty($sale_price) && $sale_price != $regular_price) {
    $json_ld["offers"]["priceValidUntil"] = date('Y-m-d', strtotime('+30 days'));
}

// Добавляем характеристики если они есть
if (!empty($specs)) {
    $json_ld["additionalProperty"] = $specs;
}

// === 6. РЕЙТИНГ ТОВАРА (Advanced Reviews + fallback WooCommerce) ===
if ( class_exists( 'Advanced_Reviews_Database' ) ) {
    $reviews_summary = Advanced_Reviews_Database::get_page_reviews_summary( get_the_ID() );
    $review_count = $reviews_summary ? intval( $reviews_summary->count ) : 0;
    if ( $review_count > 0 ) {
        $json_ld["aggregateRating"] = [
            "@type" => "AggregateRating",
            "ratingValue" => round( floatval( $reviews_summary->average ), 1 ),
            "reviewCount" => $review_count,
        ];
    }
} elseif ( function_exists( 'wc_get_product_rating_html' ) && $product->get_review_count() > 0 ) {
    $json_ld["aggregateRating"] = [
        "@type" => "AggregateRating",
        "ratingValue" => (float)$product->get_average_rating(),
        "reviewCount" => (int)$product->get_review_count()
    ];
}

// Выводим микроразметку
?>
<script type="application/ld+json">
<?= json_encode($json_ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); ?>
</script>
<?php
// === КОНЕЦ МИКРОРАЗМЕТКИ ===
?>
<style id="sabona-card-v2">
.tv{--g:#156e00;--g-d:#0f5200;--g-l:#eef6ea;--ink:#2a2d29;--ink2:#4a4e48;--mut:#7a7f78;--line:#e4e8e1;--bg:#f6f8f4;--amb:#d89200;--ok:#2d8a1c;font-size:15px;line-height:1.5;color:var(--ink);font-family:inherit;padding-bottom:20px}
.tv *,.tv *::before,.tv *::after{box-sizing:border-box}
.tv a{color:inherit}
.tv .breadcrumbs{margin:0 0 16px}
.tv-head{margin-bottom:18px}
.tv-h1{font-size:27px;line-height:1.25;font-weight:700;margin:0 0 8px;color:var(--ink);overflow-wrap:anywhere;max-width:none}
.tv-sub{display:flex;flex-wrap:wrap;align-items:center;gap:6px 18px;font-size:13px;color:var(--mut)}
.tv-sub b{color:var(--ink2);font-weight:600}
.tv .tv-sub a{color:var(--g);text-decoration:underline dotted;text-underline-offset:3px}
.tv-sub .rating-summary,.tv-sub>div{margin:0}
.tv-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,.95fr) 340px;gap:22px;align-items:start}
.tv-gal{order:1}.tv-info{order:2}.tv-buy{order:3}
.tv-gal,.tv-info,.tv-buy{background:#fff;border:1px solid var(--line);border-radius:14px;padding:18px}
.tv-gal-main{aspect-ratio:1/1;border-radius:10px;background:#fff;display:flex;align-items:center;justify-content:center;overflow:hidden;cursor:zoom-in}
.tv-gal-main img{max-width:100%;max-height:100%;width:auto;height:auto;object-fit:contain;transition:transform .25s}
.tv-gal-main:hover img{transform:scale(1.04)}
.tv-thumbs{display:flex;gap:8px;margin-top:12px;flex-wrap:wrap}
.tv-thumb{width:62px;height:62px;border:1px solid var(--line);border-radius:8px;background:#fff;padding:4px;cursor:pointer}
.tv-thumb img{width:100%;height:100%;object-fit:contain}
.tv-thumb.on{border:2px solid var(--g);padding:3px}
.tv-lbl{font-size:13px;color:var(--mut);margin:0 0 8px}
.tv-lbl b{color:var(--ink);font-size:15px;font-weight:700}
.tv-lbl--gap{margin-top:20px}
.tv-specs{list-style:none;margin:0;padding:0}
.tv-specs li{display:flex;align-items:baseline;gap:8px;font-size:14px;padding:6px 0}
.tv-specs li span:first-child{color:var(--mut);white-space:nowrap}
.tv-specs li i{flex:1;border-bottom:1px dotted #c9cec6;transform:translateY(-4px)}
.tv-specs li span:last-child{text-align:right;font-weight:600}
.tv .tv-more{display:inline-block;margin-top:8px;font-size:14px;color:var(--g);font-weight:600;cursor:pointer;text-decoration:none;border-bottom:1px solid transparent}
.tv .tv-more:hover{border-bottom-color:var(--g)}
.tv-perks{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:18px}
.tv-perk{background:var(--g-l);border-radius:10px;padding:10px 12px;font-size:13px;line-height:1.35;color:var(--ink2)}
.tv-perk b{display:block;color:var(--g);font-size:14px;margin-bottom:2px}
.tv-chips{display:flex;flex-wrap:wrap;gap:8px}
.tv .tv-chip{display:inline-flex;border:1px solid var(--line);border-radius:999px;padding:6px 12px;font-size:13px;font-weight:500;text-decoration:none;background:#fff;transition:border-color .2s}
.tv .tv-chip:hover{border-color:var(--g);color:var(--g)}
.tv .tv-chip.on{border-color:var(--g);background:var(--g-l);color:var(--g);font-weight:600}
.tv-buy{position:sticky;top:150px;box-shadow:0 8px 28px rgba(30,60,20,.08)}
.tv-price{display:flex;align-items:baseline;gap:8px;flex-wrap:wrap}
.tv-price b{font-size:32px;line-height:1.1;font-weight:700;color:var(--ink)}
.tv-price .tv-noprice{font-size:22px}
.tv-price .tv-from{font-size:16px;color:var(--mut)}
.tv-price s{font-size:16px;color:var(--mut)}
.tv-stock{display:flex;align-items:center;gap:8px;margin:12px 0 4px;font-size:14px;font-weight:600}
.tv-stock small{font-weight:400;color:var(--mut)}
.tv-dot{width:9px;height:9px;border-radius:50%;background:var(--amb);flex:0 0 9px}
.tv-dot.is-in{background:var(--ok)}
.tv-dot.is-out{background:#b3b8b0}
.tv-qty{margin-top:14px}
.tv-step{display:inline-flex;align-items:center;border:1px solid var(--line);border-radius:10px;overflow:hidden}
.tv-step button{width:42px;height:44px;border:0;background:#fff;font-size:20px;cursor:pointer;color:var(--ink);padding:0}
.tv-step button:hover{background:var(--bg)}
.tv-step input{width:64px;height:44px;border:0;text-align:center;font:700 16px inherit;font-family:inherit;-moz-appearance:textfield;padding:0;background:#fff}
.tv-step input::-webkit-outer-spin-button,.tv-step input::-webkit-inner-spin-button{-webkit-appearance:none;margin:0}
.tv-sum{margin-top:12px;padding:11px 14px;background:var(--bg);border-radius:10px;font-size:13px;color:var(--ink2);display:flex;justify-content:space-between;align-items:baseline}
.tv-sum strong{font-size:19px;color:var(--ink)}
.tv .tv-btn{display:flex;align-items:center;justify-content:center;width:100%;min-height:50px;border:0;border-radius:10px;padding:13px 16px;font:700 15px inherit;font-family:inherit;cursor:pointer;margin-top:12px;text-transform:none;letter-spacing:0;text-decoration:none;transition:background .2s,color .2s;line-height:1.2}
.tv .tv-btn--main{background:var(--g);color:#fff}
.tv .tv-btn--main:hover{background:var(--g-d);color:#fff}
.tv .tv-btn--ghost{background:#fff;color:var(--g);border:1.5px solid var(--g)}
.tv .tv-btn--ghost:hover{background:var(--g);color:#fff}
.tv-fav{display:flex;align-items:center;gap:10px;margin-top:14px;font-size:14px;color:var(--ink2);cursor:pointer}
.tv .tv-fav{flex-wrap:nowrap}
.tv .tv-fav>span{font-weight:600;white-space:nowrap}
.tv .tv-fav>*{flex:0 0 auto;width:auto;min-width:0}
.tv-ship{margin-top:16px;border-top:1px solid var(--line);padding-top:14px;display:grid;gap:12px}
.tv-ship-row{display:grid;grid-template-columns:26px 1fr;gap:10px;font-size:13px;color:var(--ink2);line-height:1.4}
.tv-ship-row i{color:var(--g);font-size:16px;margin-top:2px;text-align:center}
.tv-ship-row b{display:block;color:var(--ink);font-size:14px;font-weight:700}
.tv-tabsbar{display:flex;gap:28px;border-bottom:1px solid var(--line);margin:34px 0 0;overflow-x:auto;scrollbar-width:none}
.tv-tabsbar::-webkit-scrollbar{display:none}
.tv .tv-tab{background:none;border:0;padding:14px 0;font:600 16px inherit;font-family:inherit;color:var(--mut);cursor:pointer;white-space:nowrap;border-bottom:3px solid transparent;margin-bottom:-1px;text-decoration:none}
.tv .tv-tab.on{color:var(--ink);border-bottom-color:var(--g)}
.tv .tv-tab:hover{color:var(--g)}
.tv-pane{display:none;background:#fff;border:1px solid var(--line);border-top:0;border-radius:0 0 14px 14px;padding:24px}
.tv-pane.on{display:block}
.tv-pane h3{font-size:18px;font-weight:700;margin:0 0 10px}
.tv .tv-lead{font-size:17px;line-height:1.6;font-weight:500;color:var(--ink);margin:0 0 18px;max-width:860px}
.tv .tv-text p{margin:0 0 14px;padding:0;color:var(--ink2);line-height:1.65;max-width:860px;font-size:15px}
.tv-pane ul.tv-list{margin:0 0 12px;padding-left:20px;color:var(--ink2);max-width:760px}
.tv-pane ul.tv-list li{list-style:disc;margin-bottom:6px}
.tv-table{width:100%;max-width:760px;border-collapse:collapse;font-size:15px}
.tv-table td{padding:11px 0;border-bottom:1px solid var(--line);vertical-align:top;background:none}
.tv-table td:first-child{color:var(--mut);width:45%;padding-right:16px}
.tv-table td:last-child{font-weight:600}
.tv-cols{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:28px;max-width:960px}
.tv-bar{display:none}
.tv-lb{position:fixed;inset:0;background:rgba(20,30,15,.85);z-index:1000;display:none;align-items:center;justify-content:center;padding:24px;cursor:zoom-out}
.tv-lb.on{display:flex}
.tv-lb img{max-width:100%;max-height:100%;background:#fff;border-radius:10px}
.tv-buy .variable-wrap{margin-top:12px}
@media (max-width:1199px){
.tv-grid{grid-template-columns:minmax(0,1fr) 330px}
.tv-gal{grid-column:1}.tv-info{grid-column:1}.tv-buy{grid-column:2;grid-row:1 / span 2}
}
@media (max-width:991px){.tv-buy{top:110px}}
@media (max-width:767px){
.tv{font-size:14px}
.tv-h1{font-size:20px}
.tv-grid{grid-template-columns:minmax(0,1fr);gap:12px}
.tv-buy{grid-column:auto;grid-row:auto;position:static;box-shadow:none}
.tv-gal,.tv-info,.tv-buy{padding:14px;grid-column:auto}
.tv-gal{order:1}.tv-buy{order:2}.tv-info{order:3}
.tv-price b{font-size:28px}
.tv-perks{grid-template-columns:1fr}
.tv-tabsbar{gap:20px;margin-top:26px}
.tv .tv-tab{font-size:15px}
.tv-pane{padding:16px}
.tv-cols{grid-template-columns:1fr}
.tv-lead{font-size:15px}
.tv-bar{display:flex;position:fixed;left:0;right:0;bottom:0;z-index:600;background:#fff;border-top:1px solid var(--line);padding:10px 16px calc(10px + env(safe-area-inset-bottom));gap:12px;align-items:center;box-shadow:0 -4px 16px rgba(20,40,10,.08)}
.tv-bar-p{display:flex;flex-direction:column;line-height:1.15}
.tv-bar-p b{font-size:19px}
.tv-bar-p span{font-size:12px;color:var(--mut)}
.tv-bar .tv-btn{margin:0;flex:1;min-height:46px;padding:11px 10px;font-size:14px}
.tv-pad{height:76px}
}
</style>
<?php
// === Карточка v2 (система «tv», как макет test_tovar): данные ===
$sbc_rows = sbc_parse_specs( get_the_content() );
if ( isset( $sbc_rows['Габариты'], $sbc_rows['Размер'] ) ) {
	unset( $sbc_rows['Размер'] ); // «200-200-95» дублирует «200×200×95 мм»
}
$sbc_key  = array( 'Габариты', 'Размер', 'Объем', 'Материал', 'Количество в упаковке', 'Цвет', 'Серия', 'Форма' );
$sbc_main = array();
foreach ( $sbc_key as $k ) {
	if ( isset( $sbc_rows[ $k ] ) && count( $sbc_main ) < 6 ) {
		$sbc_main[ $k ] = $sbc_rows[ $k ];
	}
}
$sbc_fmt = function ( $n, $v ) {
	return $n === 'Объем' ? str_replace( '.', ',', $v ) : $v;
};
$sbc_under_order = ! empty( get_field( 'в_наличии' ) );
if ( $sbc_under_order ) {
	$sbc_status = 'Под заказ';
	$sbc_dot    = 'is-order';
} elseif ( $product->stock_status == 'instock' ) {
	$sbc_status = 'В наличии';
	$sbc_dot    = 'is-in';
} elseif ( $product->stock_status == 'onbackorder' ) {
	$sbc_status = 'Предзаказ';
	$sbc_dot    = 'is-order';
} else {
	$sbc_status = 'Нет в наличии';
	$sbc_dot    = 'is-out';
}
$sbc_reg  = $product->get_regular_price();
$sbc_sale = $product->get_sale_price();
$sbc_has_price = ! empty( $product->get_price() );
$sbc_is_var = $product->get_type() == 'variable';
$sbc_cur    = ( $sbc_sale && $sbc_sale !== $sbc_reg ) ? $sbc_sale : $sbc_reg;
$sbc_money  = function ( $p ) {
	return number_format( (float) $p, 2, ',', "\xC2\xA0" ) . "\xC2\xA0₽";
};
$sbc_title_clean = sbc_clean_title( html_entity_decode( get_the_title(), ENT_QUOTES, 'UTF-8' ) );

// Фото: список файлов из ACF, иначе миниатюра записи
$sbc_imgs = array();
if ( ! empty( get_field( 'ссылка_на_изображения' ) ) ) {
	foreach ( explode( ',', get_field( 'ссылка_на_изображения' ) ) as $sbc_f ) {
		$sbc_f = str_replace( ' ', '', $sbc_f );
		if ( $sbc_f !== '' ) {
			$sbc_imgs[] = '/wp-content/uploads/wpallimport/files/' . $sbc_f;
		}
	}
}
if ( ! $sbc_imgs && has_post_thumbnail() ) {
	$sbc_imgs[] = get_the_post_thumbnail_url();
}
$sbc_alt = esc_attr( get_the_title() . ' оптом в Симферополе' );

// Раздел и соседние разделы вместо левого дерева каталога
$sbc_term = null;
$sbc_pt   = get_the_terms( get_the_ID(), 'product_cat' );
if ( $sbc_pt && ! is_wp_error( $sbc_pt ) ) {
	$sbc_depth = -1;
	foreach ( $sbc_pt as $sbc_t ) {
		$sbc_d = count( get_ancestors( $sbc_t->term_id, 'product_cat' ) );
		if ( $sbc_d > $sbc_depth ) {
			$sbc_depth = $sbc_d;
			$sbc_term  = $sbc_t;
		}
	}
}
$sbc_sibs = array();
if ( $sbc_term ) {
	$sbc_sibs = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => $sbc_term->parent, 'number' => 9 ) );
	if ( is_wp_error( $sbc_sibs ) ) {
		$sbc_sibs = array();
	}
}

// Плашки «подходит для…» только из характеристик товара
$sbc_perks = array();
$sbc_g = function ( $k ) use ( $sbc_rows ) {
	return isset( $sbc_rows[ $k ] ) ? mb_strtolower( trim( $sbc_rows[ $k ] ), 'UTF-8' ) : '';
};
if ( preg_match( '/^да/u', $sbc_g( 'Совместимость с СВЧ' ) ) ) {
	$sbc_perks[] = array( 'Подходит для СВЧ', 'Можно разогревать в микроволновой печи' );
}
if ( $sbc_g( 'Вид пластика' ) === 'пищевой' ) {
	$sbc_perks[] = array( 'Пищевой пластик', 'Для хранения и переноски еды' );
}
if ( $sbc_g( 'Тип использования' ) === 'многоразовый' ) {
	$sbc_perks[] = array( 'Многоразовый', 'Можно мыть и использовать снова' );
} elseif ( $sbc_g( 'Тип использования' ) === 'одноразовый' ) {
	$sbc_perks[] = array( 'Одноразовый', 'Не нужно мыть и возвращать' );
}
if ( isset( $sbc_rows['Количество в упаковке'] ) ) {
	$sbc_perks[] = array( 'В упаковке ' . $sbc_rows['Количество в упаковке'] . ' шт.', 'Оптовая фасовка' );
}
$sbc_perks  = array_slice( $sbc_perks, 0, 4 );
$sbc_lead   = $sbc_rows ? sbc_intro_text( get_the_title(), $sbc_rows ) : '';
$sbc_descr  = get_field( 'описание' );
$sbc_order_title = esc_attr( get_the_title() );
?>
<section class="tv page-card">
	<div class="container">
		<div class="breadcrumbs">
			<?php woocommerce_breadcrumb(); ?>
		</div>

		<div class="tv-head">
			<h1 class="tv-h1"><?php the_title(); ?></h1>
			<div class="tv-sub">
				<?php echo do_shortcode( '[advanced_reviews_summary]' ); ?>
				<?php if ( ! empty( get_field( 'артикул' ) ) ) { ?><span>Артикул: <b><?php echo esc_html( get_field( 'артикул' ) ); ?></b></span><?php } ?>
				<?php if ( $sbc_term ) { ?><a href="<?php echo esc_url( get_term_link( $sbc_term ) ); ?>"><?php echo esc_html( $sbc_term->name ); ?></a><?php } ?>
			</div>
		</div>

		<div class="tv-grid">
			<div class="tv-gal">
				<div class="tv-gal-main" id="tvMain">
					<?php if ( $sbc_imgs ) { ?>
						<img id="tvMainImg" src="<?php echo esc_url( $sbc_imgs[0] ); ?>" alt="<?php echo $sbc_alt; ?>" title="<?php echo $sbc_alt; ?>" width="600" height="600">
					<?php } else { ?>
						<img id="tvMainImg" src="<?php echo esc_url( wc_placeholder_img_src() ); ?>" alt="<?php echo $sbc_alt; ?>" width="600" height="600">
					<?php } ?>
				</div>
				<?php if ( count( $sbc_imgs ) > 1 ) { ?>
					<div class="tv-thumbs" id="tvThumbs">
						<?php foreach ( $sbc_imgs as $n => $u ) { ?>
							<button type="button" class="tv-thumb<?php echo $n === 0 ? ' on' : ''; ?>" data-src="<?php echo esc_url( $u ); ?>" aria-label="Фото <?php echo (int) $n + 1; ?>"><img src="<?php echo esc_url( $u ); ?>" alt="<?php echo $sbc_alt; ?>" loading="lazy"></button>
						<?php } ?>
					</div>
				<?php } ?>
			</div>

			<aside class="tv-buy" id="tvBuy">
				<?php if ( $sbc_is_var ) { ?>
					<div class="tv-stock"><span class="tv-dot <?php echo $sbc_dot; ?>"></span><?php echo esc_html( $sbc_status ); ?></div>
					<div class="variable-wrap"><?php woocommerce_variable_add_to_cart(); ?></div>
				<?php } else { ?>
					<form class="cart" action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() ) ); ?>" method="post" enctype="multipart/form-data">
						<?php do_action( 'woocommerce_before_add_to_cart_button' ); ?>
						<?php if ( $sbc_has_price ) { ?>
							<div class="tv-price">
								<?php if ( $sbc_under_order ) { ?><span class="tv-from">от</span><?php } ?>
								<b id="tvPrice" data-price="<?php echo esc_attr( (float) $sbc_cur ); ?>"><?php echo $sbc_money( $sbc_under_order ? $sbc_reg : $sbc_cur ); ?></b>
								<?php if ( ! $sbc_under_order && $sbc_sale && $sbc_sale !== $sbc_reg ) { ?><s><?php echo $sbc_money( $sbc_reg ); ?></s><?php } ?>
							</div>
						<?php } else { ?>
							<div class="tv-price"><b class="tv-noprice">Цена по запросу</b></div>
						<?php } ?>
						<div class="tv-stock"><span class="tv-dot <?php echo $sbc_dot; ?>"></span><?php echo esc_html( $sbc_status ); ?><small>· склад в Симферополе</small></div>

						<?php if ( $sbc_has_price && ! $sbc_under_order && $product->stock_status == 'instock' ) { ?>
							<div class="tv-qty">
								<div class="tv-step">
									<button type="button" id="tvMinus" aria-label="Меньше">−</button>
									<input type="number" id="tvQty" name="quantity" value="<?php echo (int) $product->get_min_purchase_quantity(); ?>" min="1" max="9999" step="1" inputmode="numeric" aria-label="Количество" class="input-text qty text">
									<button type="button" id="tvPlus" aria-label="Больше">+</button>
								</div>
							</div>
							<div class="tv-sum"><span>Итого</span><strong id="tvTotal"><?php echo $sbc_money( $sbc_cur ); ?></strong></div>
							<button type="submit" name="add-to-cart" value="<?php echo esc_attr( $product->get_id() ); ?>" class="tv-btn tv-btn--main information-card__purchase-btn" id="tvCart">Добавить в корзину</button>
							<a href="#order-1click" class="tv-btn tv-btn--ghost fancybox" data-title="<?php echo $sbc_order_title; ?>">Купить в 1 клик</a>
						<?php } elseif ( $sbc_has_price ) { ?>
							<a href="#order-modal" class="tv-btn tv-btn--main fancybox" id="tvCart" data-title="<?php echo $sbc_order_title; ?>">Заказать</a>
						<?php } else { ?>
							<a href="#order-modal" class="tv-btn tv-btn--main fancybox" id="tvCart" data-title="<?php echo $sbc_order_title; ?>">Запросить цену</a>
						<?php } ?>
					</form>
				<?php } ?>
				<div class="tv-fav btn-like <?php echo in_array( get_the_ID(), get_user_favorites() ) ? 'active' : ''; ?>"><?php the_favorites_button(); ?><span>В избранное</span></div>
				<div class="tv-ship">
					<div class="tv-ship-row"><i class="fas fa-truck"></i><div><b>Бесплатная доставка</b>по Крыму от 3&nbsp;000&nbsp;₽, по новым территориям от 20&nbsp;000&nbsp;₽</div></div>
					<div class="tv-ship-row"><i class="fas fa-warehouse"></i><div><b>Склад в Симферополе</b>ул. Объездная, 4. Заказы принимаем пн–пт, 8:00–17:00</div></div>
					<div class="tv-ship-row"><i class="fas fa-credit-card"></i><div><b>Оплата</b>наличными со скидкой 5%, безналично с НДС или без</div></div>
				</div>
			</aside>

			<div class="tv-info">
				<?php if ( $sbc_main ) { ?>
					<p class="tv-lbl"><b>О товаре</b></p>
					<ul class="tv-specs">
						<?php foreach ( $sbc_main as $n => $v ) { ?>
							<li><span><?php echo esc_html( $n ); ?></span><i></i><span><?php echo esc_html( $sbc_fmt( $n, $v ) ); ?></span></li>
						<?php } ?>
					</ul>
					<a class="tv-more" href="#tv-tabs" data-open="specs">Все характеристики</a>
				<?php } ?>
				<?php if ( $sbc_perks ) { ?>
					<div class="tv-perks">
						<?php foreach ( $sbc_perks as $p ) { ?>
							<div class="tv-perk"><b><?php echo esc_html( $p[0] ); ?></b><?php echo esc_html( $p[1] ); ?></div>
						<?php } ?>
					</div>
				<?php } ?>
				<?php if ( $sbc_term && count( $sbc_sibs ) > 1 ) { ?>
					<p class="tv-lbl tv-lbl--gap">Другие разделы рядом</p>
					<div class="tv-chips">
						<?php foreach ( $sbc_sibs as $s ) { ?>
							<?php if ( $s->term_id === $sbc_term->term_id ) { ?>
								<span class="tv-chip on"><?php echo esc_html( $s->name ); ?></span>
							<?php } else { ?>
								<a class="tv-chip" href="<?php echo esc_url( get_term_link( $s ) ); ?>"><?php echo esc_html( $s->name ); ?></a>
							<?php } ?>
						<?php } ?>
					</div>
				<?php } ?>
			</div>
		</div>

		<div class="tv-tabsbar" id="tv-tabs" role="tablist">
			<button type="button" class="tv-tab on" data-tab="desc" role="tab">Описание</button>
			<?php if ( $sbc_rows ) { ?><button type="button" class="tv-tab" data-tab="specs" role="tab">Характеристики</button><?php } ?>
			<button type="button" class="tv-tab" data-tab="ship" role="tab">Доставка и оплата</button>
			<a class="tv-tab tv-tab--link" href="#reviewsList">Отзывы</a>
		</div>
		<div class="tv-pane on" data-pane="desc">
			<?php if ( $sbc_lead ) { ?><p class="tv-lead"><?php echo esc_html( $sbc_lead ); ?></p><?php } ?>
			<?php if ( ! empty( $sbc_descr ) ) { ?><div class="tv-text"><?php echo wpautop( wp_kses_post( $sbc_descr ) ); ?></div><?php } ?>
		</div>
		<?php if ( $sbc_rows ) { ?>
			<div class="tv-pane" data-pane="specs">
				<table class="tv-table"><tbody>
					<?php if ( ! empty( get_field( 'артикул' ) ) ) { ?><tr><td>Артикул</td><td><?php echo esc_html( get_field( 'артикул' ) ); ?></td></tr><?php } ?>
					<?php foreach ( $sbc_rows as $n => $v ) { ?>
						<tr><td><?php echo esc_html( $n ); ?></td><td><?php echo esc_html( $sbc_fmt( $n, $v ) ); ?></td></tr>
					<?php } ?>
				</tbody></table>
			</div>
		<?php } ?>
		<div class="tv-pane" data-pane="ship">
			<div class="tv-cols">
				<div>
					<h3>Доставка</h3>
					<ul class="tv-list">
						<li>Бесплатно нашим транспортом до рампы клиента: по Крыму от 3&nbsp;000&nbsp;₽, по новым территориям от 20&nbsp;000&nbsp;₽.</li>
						<li>Самовывоз со склада: Симферополь, ул. Объездная, 4.</li>
						<li>Заказы принимаем с понедельника по пятницу, 8:00–17:00.</li>
					</ul>
				</div>
				<div>
					<h3>Оплата</h3>
					<ul class="tv-list">
						<li>Наличными — скидка 5%.</li>
						<li>Безналичный расчёт с НДС или без НДС.</li>
					</ul>
				</div>
			</div>
		</div>
	</div>
</section>
<div class="tv-bar" id="tvBar">
	<div class="tv-bar-p"><b><?php echo $sbc_has_price ? ( $sbc_under_order ? 'от ' : '' ) . $sbc_money( $sbc_under_order ? $sbc_reg : $sbc_cur ) : 'Цена по запросу'; ?></b><span><?php echo esc_html( $sbc_status ); ?></span></div>
	<button type="button" class="tv-btn tv-btn--main" id="tvBarBtn"><?php echo ( $sbc_has_price && ! $sbc_under_order && $product->stock_status == 'instock' ) ? 'В корзину' : ( $sbc_has_price ? 'Заказать' : 'Запросить цену' ); ?></button>
</div>
<div class="tv-pad"></div>
<div class="tv-lb" id="tvLb"><img alt=""></div>
<script>
(function(){
	var $=function(s,c){return (c||document).querySelector(s)}, $$=function(s,c){return [].slice.call((c||document).querySelectorAll(s))};
	var mainImg=$('#tvMainImg'), lb=$('#tvLb');
	$$('.tv-thumb').forEach(function(b){b.addEventListener('click',function(){mainImg.src=b.getAttribute('data-src');$$('.tv-thumb').forEach(function(x){x.classList.remove('on')});b.classList.add('on');});});
	if($('#tvMain')){$('#tvMain').addEventListener('click',function(){$('img',lb).src=mainImg.src;lb.classList.add('on');});}
	lb.addEventListener('click',function(){lb.classList.remove('on')});
	var q=$('#tvQty'), price=$('#tvPrice'), total=$('#tvTotal');
	function fmt(n){return n.toFixed(2).replace('.',',').replace(/\B(?=(\d{3})+(?!\d))/g,'\u00a0')+'\u00a0₽'}
	function upd(){ if(!q||!price||!total) return; var v=Math.max(1,parseInt(q.value||'1',10)); total.textContent=fmt(v*parseFloat(price.getAttribute('data-price')||'0')); }
	if(q){ $('#tvMinus').addEventListener('click',function(){q.value=Math.max(1,(parseInt(q.value,10)||1)-1);upd();}); $('#tvPlus').addEventListener('click',function(){q.value=Math.min(9999,(parseInt(q.value,10)||1)+1);upd();}); q.addEventListener('input',upd); upd(); }
	function openTab(name){ $$('.tv-tab[data-tab]').forEach(function(t){t.classList.toggle('on',t.getAttribute('data-tab')===name)}); $$('.tv-pane').forEach(function(p){p.classList.toggle('on',p.getAttribute('data-pane')===name)}); }
	$$('.tv-tab[data-tab]').forEach(function(t){t.addEventListener('click',function(){openTab(t.getAttribute('data-tab'))})});
	$$('[data-open]').forEach(function(a){a.addEventListener('click',function(){openTab(a.getAttribute('data-open'))})});
	var bar=$('#tvBarBtn'), cart=$('#tvCart');
	if(bar&&cart){ bar.addEventListener('click',function(){ cart.click(); }); }
})();
</script>

<?php echo do_shortcode( '[advanced_reviews]' ); ?>

<?php // «Ранее смотрели» подгружает mu-plugins/sabona-speed.php: страница кешируется, а история просмотров у каждого своя. ?>
<div id="sabona-viewed" data-product-id="<?php echo (int) get_the_ID(); ?>"></div>
<?php if(!empty(get_field('рекомендуемые_товары'))){
	$posts = array(
		'post_type'   => 'product',
		'post_status' => 'publish',
		'meta_key'          => 'скрыть',
        'meta_value'        => false,
		'post__in' => get_field('рекомендуемые_товары'),
		'posts_per_page' => 4,
		 );

	$wp_query = new WP_Query($posts);
	if ( $wp_query->have_posts() ) { ?>
	<section class="recommendations">
		<div class="container">
			<h2 class="title-section">С этим товаром покупают</h2>
			<ul class="slider-catalog">
			<?php while ( $wp_query->have_posts() ) {
				$wp_query->the_post(); ?>
				<li>
					<?php include('sect-prod-woo.php'); ?>
				</li>
			<?php } ?>
			</ul>
		</div>
	</section>
	<?php } wp_reset_postdata();

} else {

$terms = wp_get_post_terms($wp_query->queried_object->ID, 'product_cat');
	$taxonomy_id = $terms[0]->parent;
	foreach ($terms as $value) {
		$taxonomy_id = $value->term_id;
	}

	$posts = array(
	'post_type'   => 'product',
	'post__not_in' => array($post->ID),
	'posts_per_page' => 5,
	'orderby'        => 'date',
	'no_found_rows'  => true,
	'tax_query' => [
		[
			'taxonomy' => 'product_cat',
			'field'    => 'id',
			'terms'    => $taxonomy_id
		]
		] );

$wp_query = new WP_Query($posts);
if ( $wp_query->have_posts() ) { ?>
<section class="recommendations">
	<div class="container">
		<div class="title-section">Похожие товары</div>
		<ul class="slider-catalog">
		<?php while ( $wp_query->have_posts() ) {
	        $wp_query->the_post(); ?>
			<li>
				<?php include('sect_prod-woo.php'); ?>
			</li>
		<?php } ?>
		</ul>
	</div>
</section>
<?php } wp_reset_postdata();
} ?>

<?php
get_footer();
