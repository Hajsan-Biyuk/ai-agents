<?php
/**
 * Оптика: карточка оправы. Набор фото у каждого цвета свой, переключает их js/optika.js.
 *
 * @package maintheme
 */

get_header();
$product   = optika_frame( get_queried_object_id() );
$types     = optika_types();
$materials = optika_materials();
$shape     = get_field( 'frame_shape' );
$note      = get_field( 'os_note_frame', 'option' );
$own       = get_field( 'frame_material_note' );
$material  = isset( $materials[ $product['material'] ] ) ? $materials[ $product['material'] ] : '';
$genders   = optika_genders();
$similar   = optika_similar( $product );
?>
<div class="opt-page"><div class="container">
	<?php
	optika_crumbs( optika_parents( '', 'opravy' ) + array( $product['name'] => '' ) );
	get_template_part( 'template-parts/optika/pair', null, array( 'pair' => 'glass' ) );
	?>
	<div class="opt-product">
		<div class="opt-galleries">
			<?php
			foreach ( $product['colors'] as $i => $color ) {
				$alt    = $product['title'] . ', ' . $color['name'];
				$photos = array_filter(
					array(
						array( $color['front'], 'Фото спереди', $alt ),
						array( $color['side'], 'Фото сбоку', $alt . ', вид сбоку' ),
						array( $color['face'], 'Фото на лице', $alt . ', на лице' ),
					),
					function ( $photo ) {
						return $photo[0];
					}
				);
				get_template_part(
					'template-parts/optika/gallery',
					null,
					array(
						'photos' => array_values( $photos ),
						'scheme' => $product,
						'hidden' => $i > 0,
					)
				);
			}
			?>
		</div>
		<div class="opt-info">
			<?php if ( $product['sku'] ) : ?>
				<div class="opt-info__top"><span>Артикул: <?php echo esc_html( $product['sku'] ); ?></span></div>
			<?php endif; ?>
			<h1><?php echo esc_html( $product['title'] ); ?></h1>
			<p class="opt-info__age"><?php echo esc_html( $product['meta'] ); ?></p>
			<span class="opt-price"><?php echo esc_html( $product['price_text'] ); ?></span>
			<?php if ( $note ) : ?>
				<p class="opt-info__note"><?php echo esc_html( $note ); ?></p>
			<?php endif; ?>
			<?php if ( $product['colors'] ) : ?>
				<fieldset class="opt-colors">
					<legend>Цвет: <b><?php echo esc_html( $product['colors'][0]['name'] ); ?></b></legend>
					<div>
						<?php foreach ( $product['colors'] as $i => $color ) : ?>
							<button type="button" class="opt-color" style="--c:<?php echo esc_attr( $color['hex'] ); ?>" data-name="<?php echo esc_attr( $color['name'] ); ?>" aria-label="<?php echo esc_attr( $color['name'] ); ?>" aria-pressed="<?php echo $i ? 'false' : 'true'; ?>"></button>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endif; ?>
			<div class="opt-info__buttons">
				<?php optika_buy( $product, 'opt-buy_big' ); ?>
				<?php if ( optika_lenses( 'glass' ) ) : ?>
					<a class="btn-main btn-main_dark opt-to-pair" href="<?php echo esc_url( optika_url( 'linzy/#dlya-ochkov' ) ); ?>">Подобрать линзы к оправе</a>
				<?php endif; ?>
			</div>
			<?php get_template_part( 'template-parts/optika/terms', null, array( 'label' => 'Примерка' ) ); ?>
		</div>
	</div>
	<div class="opt-details">
		<?php
		get_template_part(
			'template-parts/optika/tabs',
			null,
			array(
				'rows' => array(
					'Бренд'                => $product['brand'],
					'Страна производителя' => (string) get_field( 'frame_country' ),
					'Для кого'             => isset( $genders[ $product['gender'] ] ) ? $genders[ $product['gender'] ][0] : '',
					'Возраст'              => $product['age_label'],
					'Размер'               => $product['width'] ? optika_frame_size( $product ) : '',
					'Ширина линзы'         => optika_mm( $product['width'] ),
					'Переносица'           => optika_mm( $product['bridge'] ),
					'Длина заушника'       => optika_mm( $product['temple'] ),
					'Тип оправы'           => isset( $types[ $product['frame_type'] ] ) ? $types[ $product['frame_type'] ] : '',
					'Форма'                => $shape ? $shape->name : '',
					'Материал'             => $own ? $own : $material,
				),
				'text' => get_field( 'frame_desc' ),
			)
		);
		get_template_part( 'template-parts/optika/way', null, array( 'kind' => 'frame' ) );
		?>
	</div>
	<?php if ( $similar ) : ?>
		<section>
			<div class="opt-head"><h2 class="opt-title">Похожие оправы</h2></div>
			<div class="opt-grid"><?php optika_cards( $similar ); ?></div>
		</section>
	<?php endif; ?>
</div></div>
<?php
get_template_part( 'template-parts/optika/modal' );
get_footer();
