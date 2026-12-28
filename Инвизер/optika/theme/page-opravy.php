<?php
/**
 * Template Name: Оправы
 *
 * Список и фильтр собираются из опубликованных оправ, отбор в браузере делает js/optika.js.
 *
 * @package maintheme
 */

get_header();
$items  = optika_frames();
$h1     = get_field( 'opt_h1' );
$lead   = get_field( 'opt_lead' );
$prices = array_column( $items, 'price' );

// Варианты фильтра, для которых нет ни одной опубликованной оправы, не выводятся.
$brands = array_column( $items, 'brand', 'brand_slug' );
unset( $brands[''] );
natcasesort( $brands );
$genders = array_column( $items, 'gender' );
if ( in_array( 'unisex', $genders, true ) ) {
	array_push( $genders, 'women', 'men' );
}
$labels = array_map(
	function ( $gender ) {
		return $gender[1];
	},
	optika_genders()
);
$groups = array(
	'gender'   => array( 'Для кого', $labels, $genders ),
	'age'      => array( 'Возраст ребёнка', optika_ages(), array_merge( array(), ...array_column( $items, 'ages' ) ) ),
	'size'     => array( 'Размер (ширина линзы)', optika_sizes(), array_column( $items, 'size' ) ),
	'type'     => array( 'Тип оправы', optika_types(), array_column( $items, 'frame_type' ) ),
	'material' => array( 'Материал оправы', optika_materials(), array_column( $items, 'material' ) ),
	'color'    => array( 'Цвет', optika_colors(), array_column( array_merge( array(), ...array_column( $items, 'colors' ) ), 'key' ) ),
	'price'    => array( 'Цена, ₽', array(), array() ),
	'brand'    => array( 'Бренд', $brands, array_keys( $brands ) ),
);
?>
<div class="opt-page"><div class="container">
	<?php optika_crumbs( optika_parents( '' ) + array( get_the_title() => '' ) ); ?>
	<h1 class="title-section"><?php echo esc_html( $h1 ? $h1 : get_the_title() ); ?></h1>
	<?php if ( $lead ) : ?>
		<p class="opt-lead"><?php echo esc_html( $lead ); ?></p>
	<?php endif; ?>
	<?php get_template_part( 'template-parts/optika/pair', null, array( 'pair' => 'glass' ) ); ?>

	<?php if ( $items ) : ?>
	<div class="opt-catalog">
		<div class="opt-aside">
			<button type="button" class="opt-filter-open" aria-expanded="false" aria-controls="opt-filter">Фильтры<span></span></button>
			<form class="opt-filter" id="opt-filter">
				<?php foreach ( $groups as $name => $group ) : ?>
					<?php
					$options = array_filter(
						$group[1],
						function ( $key ) use ( $group ) {
							return in_array( (string) $key, array_map( 'strval', $group[2] ), true );
						},
						ARRAY_FILTER_USE_KEY
					);
					if ( ! $options && 'price' !== $name ) {
						continue;
					}
					?>
					<details class="opt-group<?php echo 'color' === $name ? ' opt-group_color' : ''; ?>" data-group="<?php echo esc_attr( $name ); ?>" open<?php echo 'age' === $name ? ' hidden' : ''; ?>>
						<summary><?php echo esc_html( $group[0] ); ?></summary>
						<?php if ( 'price' === $name ) : ?>
							<div class="opt-price-range">
								<input type="number" inputmode="numeric" min="0" step="100" name="price-min" placeholder="от <?php echo (int) min( $prices ); ?>" aria-label="Цена от">
								<input type="number" inputmode="numeric" min="0" step="100" name="price-max" placeholder="до <?php echo (int) max( $prices ); ?>" aria-label="Цена до">
							</div>
						<?php else : ?>
							<div class="opt-group__list">
								<?php foreach ( $options as $key => $label ) : ?>
									<label class="opt-check"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $key ); ?>">
									<?php if ( 'color' === $name ) : ?>
										<span><i style="--c:<?php echo esc_attr( $label[1] ); ?>"></i><?php echo esc_html( mb_convert_case( $label[0], MB_CASE_TITLE ) ); ?></span>
									<?php else : ?>
										<span><?php echo esc_html( $label ); ?></span>
									<?php endif; ?>
									<small></small></label>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</details>
				<?php endforeach; ?>
				<button type="button" class="btn-main opt-filter-show">Показать</button>
			</form>
		</div>
		<div class="opt-results">
			<div class="opt-bar"><span class="opt-count" aria-live="polite"></span><div class="opt-applied"></div><button type="button" class="opt-reset" hidden>Сбросить всё</button></div>
			<div class="opt-grid opt-grid_3"><?php optika_cards( $items, 'h2' ); ?></div>
			<div class="opt-empty" hidden><p>Оправ с такими параметрами сейчас нет.</p><button type="button" class="opt-reset">Показать все оправы</button></div>
		</div>
	</div>
	<?php endif; ?>
</div></div>
<?php
get_template_part( 'template-parts/optika/help' );
get_template_part( 'template-parts/optika/modal' );
get_footer();
