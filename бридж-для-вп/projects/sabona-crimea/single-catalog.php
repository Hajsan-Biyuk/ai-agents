<?php
get_header();
?>
<section class="page-card">
	<div class="container">
		<!-- <ul class="breadcrumbs">
			<li><a href="#">Главная</a></li>
			<li><a href="#">Упаковочные материалы</a></li>
			<li><a href="#">Пакеты, пленка</a></li>
			<li>Пакет полиэтиленовый</li>
		</ul> -->
		<div class="breadcrumbs">
			<?php
			if(function_exists('bcn_display'))
			{
				bcn_display();
			}
			?>
		</div>
		<?php
		$terms_tax = get_the_terms( $post->ID, 'catalog_cat' );
		// if( $terms_tax ){
		// 	$term_tax = array_shift( $terms_tax );
		
		// 	// теперь можно можно вывести название термина
		// 	// $term_tax->term_id;
		// }		
		?>
		<div class="row">
  <div class="col-lg-3">
    <?php include('template-parts/sect_category.php'); ?>
  </div>
  <div class="col-lg-9">
    <div class="row">
      <?php
      while ( have_posts() ) :
        the_post();

        if (!empty(get_field('ссылка_на_изображения'))) {
          $array_img = explode(",", get_field('ссылка_на_изображения'));
          $url_before = "/wp-content/uploads/wpallimport/files/";
        }

        if (!empty($array_img)) {
      ?>
        <div class="col-lg-4">
          <ul class="slider-for">
            <?php foreach ($array_img as $v_f) {
              $trimmed = str_replace(' ', '', $v_f); ?>
              <li>
                <a href="<?php echo $url_before.$trimmed; ?>" class="slider-for__item fancybox" data-fancybox="for">
                  <img src="<?php echo $url_before.$trimmed; ?>" alt="alt">
                </a>
              </li>
            <?php } ?>
          </ul>
          <ul class="slider-nav">
            <?php foreach ($array_img as $v_n) {
              $trimmed_n = str_replace(' ', '', $v_n); ?>
              <li>
                <div class="slider-nav__item">
                  <img src="<?php echo $url_before.$trimmed_n; ?>" alt="alt">
                </div>
              </li>
            <?php } ?>
          </ul>
        </div>
      <?php } elseif (!empty(get_field('галерея_изображений'))) { ?>
        <div class="col-lg-4">
          <ul class="slider-for">
            <?php foreach (get_field('галерея_изображений') as $v_f) { ?>
              <li>
                <a href="<?php echo $v_f['sizes']['large']; ?>" class="slider-for__item fancybox" data-fancybox="for">
                  <img src="<?php echo $v_f['sizes']['large']; ?>" alt="alt">
                </a>
              </li>
            <?php } ?>
          </ul>
          <ul class="slider-nav">
            <?php foreach (get_field('галерея_изображений') as $v_n) { ?>
              <li>
                <div class="slider-nav__item">
                  <img src="<?php echo $v_n['sizes']['medium']; ?>" alt="alt">
                </div>
              </li>
            <?php } ?>
          </ul>
        </div>
      <?php } elseif (has_post_thumbnail()) { ?>
        <div class="col-lg-4">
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

      <div class="col-lg-5">
        <h1 class="title-card"><?php the_title(); ?></h1>
        <div class="features">
          <h2>Характеристики</h2>
          <?php if (!empty(get_field('артикул'))) { ?>
            <p><strong>Артикул:</strong> <strong><?php echo get_field('артикул'); ?></strong></p>
          <?php } if (!empty(get_field('в_наличии'))) { ?>
            <p class="features__amount"><strong>В наличии:</strong> <?php echo get_field('в_наличии'); ?></p>
          <?php } if (get_the_content()) {
            the_content();
          } ?>
        </div>
        <?php if(!empty(get_field('цена'))){ ?>
          <p><strong>Цена:</strong> <strong><?php echo get_field('цена'); ?> руб.</strong></p>
        <?php } ?>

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

        <a href="#order-modal" class="btn-main fancybox" data-title="<?php the_title(); ?>">Заказать</a>
      </div>

      <!-- Описание на всю ширину внутри col-lg-9 -->
      <?php if (!empty(get_field('описание'))) { ?>
        <div class="col-lg-12">
          <div class="card-descrip" style="margin-top: 30px;">
            <h2>Описание</h2>
            <?php echo get_field('описание'); ?>
          </div>
        </div>
      <?php } ?>

      <?php endwhile; ?>
    </div> <!-- .row внутри col-lg-9 -->
  </div> <!-- .col-lg-9 -->
</div> <!-- .row -->

	</div>
</section>

<?php if(!empty(get_field('рекомендуемые_товары'))){
	$posts = array( 
		'post_type'   => 'catalog',   
		'post_status' => 'publish',
		'meta_key'          => 'скрыть',//acf field name
        'meta_value'        => false,//acf field value              
		'post__in' => get_field('рекомендуемые_товары'),
		'posts_per_page' => -1,		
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
					<?php include('sect-prod.php'); ?>
				</li>
			<?php } ?>		
			</ul>
		</div>
	</section>
	<?php } wp_reset_postdata(); // сброс

} else {

$terms = wp_get_post_terms($wp_query->queried_object->ID, 'catalog_cat');
// var_dump($terms);
	$taxonomy_id = $terms[0]->parent;
	foreach ($terms as $value) {
		// if($value->parent == 0 ) {
			$taxonomy_id = $value->term_id;
		// }
	}
									
	$posts = array( 
	'post_type'   => 'catalog',                 
	'post__not_in' => array($post->ID),
	'posts_per_page' => 5,
	'orderby'        => 'rand',
	'tax_query' => [
		[
			'taxonomy' => 'catalog_cat',
			'field'    => 'id',
			'terms'    => $taxonomy_id	    
		]
		] );

$wp_query = new WP_Query($posts);
if ( $wp_query->have_posts() ) { ?>
<section class="recommendations">
	<div class="container">
		<h2 class="title-section">Похожие товары</h2>
		<ul class="slider-catalog">
		<?php while ( $wp_query->have_posts() ) {                  
	        $wp_query->the_post(); ?>
			<li>
				<?php include('sect-prod.php'); ?>
			</li>
		<?php } ?>		
		</ul>
	</div>
</section>
<?php } wp_reset_postdata(); // сброс
} ?>
<?php
// Получение данных
$title = get_the_title();
$description = get_field('описание') ?: get_the_excerpt();
$image_url = get_the_post_thumbnail_url() ?: '';
$sku = get_field('артикул');
$currency = 'RUB';

// Формируем JSON-LD с offers без price и всегда InStock
$json_ld = [
  "@context" => "https://schema.org/",
  "@type" => "Product",
  "name" => $title,
  "image" => [$image_url],
  "description" => wp_strip_all_tags($description),
  "sku" => $sku,
  "offers" => [
    "@type" => "Offer",
    "url" => get_permalink(),
    "priceCurrency" => $currency,
    "availability" => "https://schema.org/InStock",
    "itemCondition" => "https://schema.org/NewCondition"
  ]
];
?>

<script type="application/ld+json">
<?= json_encode($json_ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); ?>
</script>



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