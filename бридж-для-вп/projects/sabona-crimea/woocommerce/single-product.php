<?php
get_header();
the_post();
global $product;
$terms = get_the_terms($product->get_id(), 'product_cat');
$url = ((!empty($_SERVER['HTTPS'])) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];

// === ФУНКЦИЯ ДЛЯ ПАРСИНГА ХАРАКТЕРИСТИК ИЗ HTML КОНТЕНТА ===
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

<section class="page-card">
	<div class="container">
		<div class="breadcrumbs">
			<?php woocommerce_breadcrumb(); ?>
		</div>
		<?php
		$terms_tax = get_the_terms( $post->ID, 'product_cat' );
		?>
		<div class="row">
			<div class="col-lg-3">
				<?php include('sect_category-woo.php'); ?>
			</div>
			<div class="col-lg-9">
				<div class="row">
					<?php
					if (!empty(get_field('ссылка_на_изображения'))) {
						$array_img = explode(",", get_field('ссылка_на_изображения'));
						$url_before = "/wp-content/uploads/wpallimport/files/";
					}

					if (!empty($array_img)) {
					?>
						<div class="col-lg-5">
							<ul class="slider-for">
								<?php foreach ($array_img as $v_f) {
									$trimmed = str_replace(' ', '', $v_f); ?>
									<li>
										<a href="<?php echo $url_before.$trimmed; ?>" class="slider-for__item fancybox" data-fancybox="for">
											<img src="<?php echo $url_before.$trimmed; ?>" alt="<?php the_title(); ?> оптом в Симферополе" title="<?php the_title(); ?> оптом в Симферополе">
										</a>
									</li>
								<?php } ?>
							</ul>
							<ul class="slider-nav">
								<?php foreach ($array_img as $v_n) {
									$trimmed_n = str_replace(' ', '', $v_n); ?>
									<li>
										<div class="slider-nav__item">
											<img src="<?php echo $url_before.$trimmed_n; ?>" alt="<?php the_title(); ?> оптом в Симферополе" title="<?php the_title(); ?> оптом в Симферополе">
										</div>
									</li>
								<?php } ?>
							</ul>
						</div>
					<?php } elseif (has_post_thumbnail()) { ?>
						<div class="col-lg-5">
							<ul class="slider-for">
								<li>
									<a href="<?php the_post_thumbnail_url(); ?>" class="slider-for__item fancybox" data-fancybox="for">
										<img src="<?php the_post_thumbnail_url(); ?>" alt="alt">
									</a>
								</li>
							</ul>
							<ul class="slider-nav">
								<li>
									<div class="slider-nav__item">
										<img src="<?php the_post_thumbnail_url(); ?>" alt="alt">
									</div>
								</li>
							</ul>
						</div>
					<?php } ?>

					<div class="col-lg-7">
						<h1 class="title-card"><?php the_title(); ?></h1>

						<?php echo do_shortcode( '[advanced_reviews_summary]' ); ?>

						<div class="features">
							<strong class="title-form">Характеристики</strong>
							<?php if (!empty(get_field('артикул'))) { ?>
								<p><strong>Артикул:</strong> <strong><?php echo get_field('артикул'); ?></strong></p>
							<?php } if(!empty(get_field('в_наличии'))){ ?>
								<p class="features__amount"><strong>Статус наличия:</strong> Под заказ</p>
							<?php } elseif($product->stock_status == 'instock') { ?>
								<p class="features__amount"><strong>Статус наличия:</strong> В наличии</p>
							<?php } elseif($product->stock_status == 'onbackorder') { ?>
								<p class="features__amount"><strong>Статус наличия:</strong> Предзаказ</p>
							<?php } else { ?>
								<p class="features__amount"><strong>Статус наличия:</strong> Нет в наличии</p>
							<?php }
							if (get_the_content()) {
								the_content();
							} ?>
						</div>
						<?php if($product->get_type() == "variable"){ ?>
							<div class="variable-wrap">
								<?php woocommerce_variable_add_to_cart(); ?>
							</div>
						<?php } else { ?>
							<?php if(!empty($product->get_price())){ ?>
								<form class="cart" action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() ) ); ?>" method="post" enctype='multipart/form-data'>
									<?php do_action( 'woocommerce_before_add_to_cart_button' ); ?>
									<?php
									// Функция для безопасного форматирования цены с копейками
									function format_price_display($price) {
										return number_format((float)$price, 2, ',', ' ');  // 1 234,56 руб
									}

									// Получаем цены
									$sale_price = $product->get_sale_price();
									$regular_price = $product->get_regular_price();

									if(!empty(get_field('в_наличии'))){
										echo '<p><strong>Цена: от </strong> <strong>' . format_price_display($regular_price) . ' ₽</strong></p>';
									} else {
										// Выводим обычную цену с классом crossed, если есть акционная цена
										if ($sale_price && $sale_price !== $regular_price) {
											echo '<div class="price-card crossed"><span>' . format_price_display($regular_price) . ' ₽</span></div>';
										} else {
											echo '<p><strong>Цена:</strong> <strong>' . format_price_display($regular_price) . ' ₽</strong></p>';
										}

										// Выводим акционную цену, если она есть
										if ($sale_price && $sale_price !== $regular_price) {
											echo '<div class="price-card"><span>' . format_price_display($sale_price) . ' ₽</span></div>';
										}
									}
									?>
									<div class="buttons-card catalog-wrap">
										<?php if(!empty(get_field('в_наличии'))){ ?>
											<a href="#order-modal" class="btn-main fancybox" data-title="<?php the_title(); ?>">Заказать</a>
										<?php } elseif($product->stock_status == 'instock'){ ?>
											<div class="quantity-wrapper">
												<button type="button" class="quantity-btn quantity-minus">−</button>
												<input type="number"
													name="quantity"
													value="<?php echo $product->get_min_purchase_quantity(); ?>"
													min="1"
													max="100"
													step="1"
													class="input-text qty text"
													inputmode="numeric"
													readonly>
												<button type="button" class="quantity-btn quantity-plus">+</button>
											</div>
											<button type="submit" name="add-to-cart" value="<?php echo esc_attr( $product->get_id() ); ?>" class="qwe btn information-card__purchase-btn btn-main">добавить в корзину</button>
											<p><br><a href="#order-1click" class="btn-main fancybox" data-title="<?php the_title(); ?>">Заказать в 1 клик</a></p>
										<?php } else { ?>
											<a href="#order-modal" class="btn-main fancybox" data-title="<?php the_title(); ?>">Заказать</a>
										<?php } ?>
										<a href="#" class="btn-like"></a>
										<div><strong>В избранное</strong></div>
										<?php $result = in_array(get_the_ID(), get_user_favorites()); ?>
										<div class="btn-like <?php if($result){ ?>active<?php } ?>"><?php the_favorites_button() ?></div>
									</div>
								</form>
							<?php } else { ?>
								<div class="price-card"><p><strong>Стоимость не указана</strong></p></div>
								<div class="buttons-card">
									<a href="#order-modal" class="btn-main fancybox" data-title="<?php the_title(); ?>">Запросить цену</a>
									<a href="#" class="btn-like"></a>
									<div><strong>В избранное</strong></div>
									<?php $result = in_array(get_the_ID(), get_user_favorites()); ?>
									<div class="btn-like <?php if($result){ ?>active<?php } ?>"><?php the_favorites_button() ?></div>
								</div>
							<?php }
						} ?>
						<!-- <a href="#order-modal-1click" data-title="<?php the_title();?>" data-img="<?php echo $img_data; ?>" data-url="<?php echo $url; ?>" class="fancybox btn-main">Купить в 1 клик</a> -->
						<!-- Сквозной блок "Доставка и оплата" -->
						<div class="delivery-accordion" style="margin-top: 20px; border: 1px solid #e0e0e0; border-radius: 8px; background: #fafafa; font-size: 14px;">
							<button class="delivery-toggle" style="background: none; border: none; padding: 15px 20px; width: 100%; text-align: left; font-weight: bold; cursor: pointer;">
								Доставка 🚚 и Оплата 💳<span style="float: right;">+</span>
							</button>
							<div class="delivery-content" style="display: none; padding: 0 20px 20px 20px;">
								<p><strong>Прием заказов:</strong> пн–пт, 8:00–17:00</p>
								<p><strong>Доставка:</strong><br>
									Бесплатно<br>
									по Крыму — от 3 000 ₽<br>
									Новые территории — от 20 000 ₽</p>
								<p><strong>Оплата:</strong><br>
									Наличными (−5% скидка)<br>
									Безналично с НДС / без НДС
								</p>
							</div>
						</div>
					</div>

					<!-- Описание на всю ширину внутри col-lg-9 -->
					<?php if (!empty(get_field('описание'))) { ?>
						<div class="col-lg-12">
							<div class="card-descrip" style="margin-top: 30px;">
								<h2>Описание "<?php the_title(); ?>"</h2>
								<?php echo get_field('описание'); ?>
							</div>
						</div>
					<?php } ?>
				</div> <!-- .row внутри col-lg-9 -->
			</div> <!-- .col-lg-9 -->
		</div> <!-- .row -->
	</div>
</section>

<?php echo do_shortcode( '[advanced_reviews]' ); ?>

<?php
// === Блок "Ранее смотрели" ===
$viewed_products = array();

// Получаем ID просмотренных товаров из куки WooCommerce
if ( ! empty( $_COOKIE['woocommerce_recently_viewed'] ) ) {
    $viewed_products = explode( '|', wp_unslash( $_COOKIE['woocommerce_recently_viewed'] ) );
    $viewed_products = array_filter( array_map( 'absint', $viewed_products ) );
}

// Убираем из списка текущий товар, чтобы он не дублировался
if ( ! empty( $viewed_products ) && ( $current_id = get_the_ID() ) ) {
    $viewed_products = array_diff( $viewed_products, array( $current_id ) );
}

if ( ! empty( $viewed_products ) ) :

    // Создаём свой запрос
    $recently_viewed_query = new WP_Query( array(
        'post_type'           => 'product',
        'post__in'            => $viewed_products,
        'posts_per_page'      => 4,
        'no_found_rows'       => true,
        'ignore_sticky_posts' => true,
        'orderby'             => 'post__in',
    ) );

    if ( $recently_viewed_query->have_posts() ) : ?>
        <section class="recommendations viewed-products">
            <div class="container">
                <div class="title-section">Ранее смотрели</div>
                <ul class="slider-catalog">
                    <?php while ( $recently_viewed_query->have_posts() ) : $recently_viewed_query->the_post(); ?>
                        <?php global $product; ?>
                        <li>
                            <?php include 'sect_prod-woo.php'; ?>
                        </li>
                    <?php endwhile; ?>
                </ul>
            </div>
        </section>

        <?php
        wp_reset_postdata();
    endif;

endif;
?>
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

<script>
  document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.querySelector('.delivery-toggle');
    const content = document.querySelector('.delivery-content');
    const icon = toggle.querySelector('span');

    toggle.addEventListener('click', function () {
      const isVisible = content.style.display === 'block';
      content.style.display = isVisible ? 'none' : 'block';
      icon.textContent = isVisible ? '+' : '−';
    });
  });
</script>

<?php
get_footer();
