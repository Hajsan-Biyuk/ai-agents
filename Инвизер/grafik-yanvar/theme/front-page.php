<?php
get_header();
?>

<section class="billbord leaf-container">
	
    <div class="container">
        <?php if(!empty(get_field('баннер'))){ $i = 0 ?>
            <div class="slider-banner">
                <?php foreach (get_field('баннер') as $v_banner) {
                    // Слайд с датой «Показывать по» пропадает на следующий день.
                    if(!empty($v_banner['показывать_по']) && $v_banner['показывать_по'] < wp_date('Y-m-d')){ continue; } ?>
                    <div>
                        <div class="item-banner<?php if(empty($v_banner['изображение'])){ ?> item-banner_photo<?php } ?>">
						
							<div class="title-section"><?php echo $v_banner['заголовок']; ?></div>
							
                            <div class="title-middle"><?php echo $v_banner['подзаголовок']; ?></div>
                            <?php if(!empty($v_banner['кнопка']['ссылка_кнопки'])){ ?>
                                <a href="<?php echo $v_banner['кнопка']['ссылка_кнопки']; ?>" class="btn-main <?php if(!empty($v_banner['кнопка']['модалка'])){ ?>fancybox<?php } ?>"><?php echo $v_banner['кнопка']['текст_кнопки']; ?></a>
                            <?php } ?>
                            <?php if(!empty($v_banner['фон'])){ ?>
                                <div class="item-banner__back">
                                    <img src="<?php echo $v_banner['фон']['url']; ?>" alt="">
                                </div>
                            <?php } if(!empty($v_banner['изображение'])){ ?>
                                <div class="item-banner__image">
                                    <img src="<?php echo $v_banner['изображение']['url']; ?>" alt="<?php echo esc_attr( wp_strip_all_tags( $v_banner['заголовок'] ) ); ?>">
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>             
            </div>
        <?php } if(!empty(get_field('преимущества'))){ ?>
            <div class="row row_advantages">
                <?php foreach (get_field('преимущества') as $v_adv) { ?>
                    <div class="col-xl-3 col-md-6">
                        <div class="item-advantage">
                            <?php if(!empty($v_adv['иконка'])){ ?>
                                <div class="item-advantage__icon">
                                    <img src="<?php echo $v_adv['иконка']['sizes']['medium']; ?>" alt="">
                                    <div class="spinner-item spinner-item_1"></div>
                                    <div class="spinner-item spinner-item_2"></div>
                                    <div class="spinner-item spinner-item_3"></div>
                                    <div class="spinner-item spinner-item_4"></div>
                                </div>
                            <?php } ?>
                            <div class="item-advantage__content">
                                <?php echo $v_adv['текст']; ?>
                            </div>
                        </div>
                    </div>
                <?php } ?>              
            </div>
        <?php } ?>
    </div>
</section>

<?php
 include('template-parts/sect_services.php');
?>

<?php include('template-parts/sect_service_quiz.php'); ?>

<?php
$paged = get_query_var('paged') ?: 1;
$post_arg = array(
    'post_type' => 'team',
    'post_status' => 'publish',
    'posts_per_page' => '12',
    'paged' => $paged,
    'orderby' => array(
                'sort' => 'ASC',
                'date' => 'DESC',
            ),
    );
    $itemList = new WP_Query($post_arg);
    if ( $itemList->have_posts() ) { ?> 

<?php } if(!empty(get_field('прайс'))){ ?>
		<div class="container">
			<!-- ИСПРАВЛЕНО: был div -->
			<h2 class="title-section">Цены на офтальмологические услуги</h2>
            <div class="table-main">
				
                <table>
                    <thead>
                        <tr>
                            <th>Код услуги</th>
                            <th>Наименование услуги</th>
                            <th>Ед. измерения</th>
                            <th>Стоимость в руб. (без НДС)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (get_field('прайс') as $v_pr) { ?>
                            <tr>
                                <td><?php echo $v_pr['код_услуги']; ?></td>
                                <td><?php echo $v_pr['наименование_услуги']; ?></td>
                                <td><div class="title-td"><?php echo $v_pr['ед_измерения']; ?></div></td>
                                <td><div class="price-value"><?php echo $v_pr['стоимость']; ?></div></td>
                            </tr>
                        <?php } ?>                       
                    </tbody>
                </table>
				<div class="full-price-button-container">
                <a href="/preyskurant-tsen/" class="btn-full-price">Полный прейскурант цен</a>
            </div>
            </div>
		</div>
        <?php } ?>

<!-- описание -->
<?php if(!empty(get_field('информация')['описание'])){ ?>    
         <div class="container">
			<div class="service-info service-info_main">
                <div class="row">
                    <div class="col-lg-8">
                        <h2 class="title-middle"><?php echo get_field('информация')['заголовок']; ?></h2>
                        <?php echo get_field('информация')['описание']; ?>
                    </div>
                    <?php if(!empty(get_field('информация')['изображение'])){ ?>
                        <div class="col-lg-4">
                            <div class="service-info__image">
                                <img src="<?php echo get_field('информация')['изображение']['sizes']['large']; ?>" alt="Детская офтальмологическая клиника Инвизер">
                            </div>
                        </div>
                    <?php } ?>
                </div>
            </div> 
		</div>   
			
<?php } ?>

<section class="team">
    <div class="container">
        <!-- ИСПРАВЛЕНО: был div -->
        <h2 class="title-section">Наша команда специалистов</h2>
  		 </div>
    <div class="slider-team">
    <?php while ( $itemList->have_posts() ) {
        $itemList->the_post(); ?>
        <div>
            <div class="item-team">
                <div class="item-team__image">
                    <?php if ( has_post_thumbnail() ){ ?>
                        <img src="<?php the_post_thumbnail_url(); ?>" alt="<?php the_title_attribute(); ?>">
                    <?php } elseif(!empty(get_field('галерея_изображений'))){ ?>
                        <img src="<?php echo get_field('галерея_изображений')[0]['sizes']['large']; ?>" alt="<?php the_title_attribute(); ?>">
                    <?php } ?>
                </div>
                <div class="item-team__title"><?php the_title(); ?></div>
                <?php echo get_field('краткое_описание'); ?>
            </div>
        </div>
    <?php } wp_reset_postdata(); ?>   
    </div>
</section>


<?php
    include('template-parts/sect_consultation.php');
?>

<?php $history = get_field('истории'); ?>
<section class="histories leaf-container">
    <div class="container">
        <div class="head-section">
            <!-- ИСПРАВЛЕНО: был div -->
            <h2 class="title-section">Истории наших пациентов</h2>
           
        </div>
        <div class="row">
            <div class="col-lg-6">
                <div class="info-history">
                    <!-- ИСПРАВЛЕНО: был div -->
                    <h3 class="title-middle"><?php echo $history['заголовок']; ?></h3>
                    <?php echo $history['описание']; ?>
                </div>
            </div>
            <?php if(!empty($history['блоки'])){ ?>
                <div class="col-lg-6">
                    <div class="row row_histories">
                        <?php foreach ($history['блоки'] as $v_bl) { ?>
                            <div class="col-6">
                                <div class="item-history">
                                    <div class="item-history__value">
                                        <span><?php echo $v_bl['значение']; ?></span>
                                        <div class="spinner-item spinner-item_1"></div>
                                        <div class="spinner-item spinner-item_2"></div>
                                        <div class="spinner-item spinner-item_3"></div>
                                        <div class="spinner-item spinner-item_4"></div>
                                    </div>
                                    <div class="item-history__content">
                                        <div class="item-history__title"><?php echo $v_bl['заголовок']; ?></div>
                                        <p><?php echo $v_bl['текст']; ?></p>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>   
						<!-- НОВЫЙ ПОСТОЯННЫЙ ЭЛЕМЕНТ -->
                        <div class="col-6">
                            <a href="https://invizer.ru/istorii-nashih-patsientov/" class="item-history item-history_link">
                                <div class="item-history__value">
                                    <div class="spinner-item spinner-item_1"></div>
                                    <div class="spinner-item spinner-item_2"></div>
                                    <div class="spinner-item spinner-item_3"></div>
                                    <div class="spinner-item spinner-item_4"></div>
                                </div>
                                <div class="item-history__content">
                                    <div class="item-history__title">Все истории пациентов</div>
                                </div>
                            </a>
                        </div>
                        <!-- КОНЕЦ ПОСТОЯННОГО ЭЛЕМЕНТА -->
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>
</section>
<section class="team">
    <div class="container">
        <!-- ИСПРАВЛЕНО: был div -->
        <h2 class="title-section">Наше оборудование</h2>
    </div>
    <div class="slider-team">
        <?php
        // Получаем данные из поля "список_оборудования" со страницы с ID 91
        $equipment_list = get_field('список_оборудования', 91);

        if ($equipment_list) :
            foreach ($equipment_list as $item) :
        ?>
                <div>
                    <div class="item-team">
                        <div class="item-team__image">
                            <?php if (!empty($item['фото_оборудования'])) : ?>
                                <img src="<?php echo esc_url($item['фото_оборудования']); ?>" alt="<?php echo esc_attr($item['название_оборудования']); ?>">
                            <?php else : ?>
                                <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='280' height='220'%3E%3Crect fill='%23ddd' width='280' height='220'/%3E%3C/svg%3E" alt="Изображение отсутствует">
                            <?php endif; ?>
                        </div>
                        <div class="item-team__title"><?php echo esc_html($item['название_оборудования']); ?></div>
                    </div>
                </div>
        <?php
            endforeach;
        endif;
        ?>
    </div>
</section>
<?php if(!empty(get_field('отзыв', 157))){ ?>
    <section class="reviews">
        <div class="container">
            <!-- ИСПРАВЛЕНО: был div -->
            <h2 class="title-section">Отзывы о нашей работе</h2>
        </div>
        <div class="slider-reviews">
            <?php foreach (get_field('отзыв', 157) as $v_rev) { ?>
                <div>
                    <div class="item-review">
                        <div class="reviews-wr unit-review">
                            <div class="review-title"><?php echo $v_rev['фио']; ?></div>
                            <div class="review-descrip"><?php echo $v_rev['текст_отзыва']; ?></div>
                        </div>
                    </div>
                </div>
            <?php } ?>
         
        </div>
    </section>
<?php } ?>
<?php
get_footer();