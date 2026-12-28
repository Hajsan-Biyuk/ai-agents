<?php
/**
 * Оптика: карточка линз, контактных и для очков.
 *
 * @package maintheme
 */

get_header();
$product = optika_lens( get_queried_object_id() );
$glass   = 'glass' === $product['type'];
$note    = get_field( $glass ? 'os_note_glass' : 'os_note_contact', 'option' );
$photos  = array();
foreach ( $product['photos'] as $i => $photo ) {
	$photos[] = array( $photo, 'Фото ' . ( $i + 1 ), $product['title'] . ( $i ? ', фото ' . ( $i + 1 ) : '' ) );
}
$others = array_slice(
	array_filter(
		optika_lenses( $product['type'] ),
		function ( $item ) use ( $product ) {
			return $item['id'] !== $product['id'];
		}
	),
	0,
	4
);
if ( $glass ) {
	$rows = array(
		'Материал'           => (string) get_field( 'lens_material' ),
		'Производитель'      => $product['brand'],
		'Индекс преломления' => (string) get_field( 'lens_index' ),
		'Покрытие'           => (string) get_field( 'lens_coating' ),
		'Назначение'         => (string) get_field( 'lens_purpose' ),
		'Как заказать'       => 'По рецепту',
	);
} else {
	$rows = array(
		'Бренд'           => $product['brand'],
		'Срок замены'     => (string) get_field( 'lens_replace' ),
		'В упаковке'      => $product['pack'] ? optika_pieces( $product['pack'] ) : '',
		'Оптическая сила' => (string) get_field( 'lens_power' ),
		'Радиус кривизны' => optika_mm( get_field( 'lens_radius' ) ),
		'Диаметр'         => optika_mm( get_field( 'lens_diameter' ) ),
		'Материал'        => (string) get_field( 'lens_material' ),
	);
}
?>
<div class="opt-page"><div class="container">
	<?php
	optika_crumbs( optika_parents( '', 'linzy' ) + array( $product['title'] => '' ) );
	if ( $glass ) {
		get_template_part( 'template-parts/optika/pair', null, array( 'pair' => 'frame' ) );
	}
	?>
	<div class="opt-product">
		<?php
		get_template_part(
			'template-parts/optika/gallery',
			null,
			array(
				'photos' => $photos,
				'scheme' => null,
				'hidden' => false,
			)
		);
		?>
		<div class="opt-info">
			<?php if ( $product['sku'] ) : ?>
				<div class="opt-info__top"><span>Артикул: <?php echo esc_html( $product['sku'] ); ?></span></div>
			<?php endif; ?>
			<h1><?php echo esc_html( $product['title'] ); ?></h1>
			<p class="opt-info__age"><?php echo esc_html( $product['note'] ); ?></p>
			<span class="opt-price"><?php echo esc_html( $product['price_text'] ); ?></span>
			<?php if ( $note ) : ?>
				<p class="opt-info__note"><?php echo esc_html( $note ); ?></p>
			<?php endif; ?>
			<div class="opt-info__buttons">
				<?php optika_buy( $product, 'opt-buy_big' ); ?>
				<?php if ( $glass && optika_frames() ) : ?>
					<a class="btn-main btn-main_dark opt-to-pair" href="<?php echo esc_url( optika_url( 'opravy/' ) ); ?>">Подобрать оправу к линзам</a>
				<?php endif; ?>
			</div>
			<?php get_template_part( 'template-parts/optika/terms', null, array( 'label' => $glass ? 'Подбор' : 'Самовывоз' ) ); ?>
		</div>
	</div>
	<div class="opt-details">
		<?php
		get_template_part(
			'template-parts/optika/tabs',
			null,
			array(
				'rows' => $rows,
				'text' => get_field( 'lens_desc' ),
			)
		);
		get_template_part( 'template-parts/optika/way', null, array( 'kind' => 'lens' ) );
		?>
	</div>
	<?php if ( $others ) : ?>
		<section>
			<div class="opt-head"><h2 class="opt-title"><?php echo $glass ? 'Другие линзы для очков' : 'Другие контактные линзы'; ?></h2></div>
			<div class="opt-grid"><?php optika_cards( $others ); ?></div>
		</section>
	<?php endif; ?>
</div></div>
<?php
get_template_part( 'template-parts/optika/modal' );
get_footer();
