<?php
/**
 * Template Name: Линзы
 *
 * Два раздела: контактные линзы и линзы для очков. Раздел без товаров не выводится.
 *
 * @package maintheme
 */

get_header();
$h1       = get_field( 'opt_h1' );
$lead     = get_field( 'opt_lead' );
$note     = get_field( 'opt_glass_note' );
$sections = array_filter(
	array(
		'contact' => optika_lenses( 'contact' ),
		'glass'   => optika_lenses( 'glass' ),
	)
);
$anchors  = array(
	'contact' => 'kontaktnye',
	'glass'   => 'dlya-ochkov',
);
?>
<div class="opt-page"><div class="container">
	<?php optika_crumbs( optika_parents( '' ) + array( get_the_title() => '' ) ); ?>
	<h1 class="title-section"><?php echo esc_html( $h1 ? $h1 : get_the_title() ); ?></h1>
	<?php if ( $lead ) : ?>
		<p class="opt-lead"><?php echo esc_html( $lead ); ?></p>
	<?php endif; ?>

	<?php foreach ( $sections as $kind => $items ) : ?>
		<section class="opt-section" id="<?php echo esc_attr( $anchors[ $kind ] ); ?>">
			<div class="opt-head"><h2 class="opt-title"><?php the_field( 'opt_' . $kind . '_title' ); ?></h2></div>
			<?php
			if ( 'glass' === $kind ) {
				get_template_part( 'template-parts/optika/pair', null, array( 'pair' => 'frame' ) );
			}
			?>
			<div class="opt-grid"><?php optika_cards( $items ); ?></div>
			<?php if ( 'glass' === $kind && $note ) : ?>
				<p class="opt-note"><?php echo esc_html( $note ); ?></p>
			<?php endif; ?>
		</section>
	<?php endforeach; ?>

	<?php
	get_template_part(
		'template-parts/optika/way',
		null,
		array(
			'kind' => 'lens',
			'wide' => true,
		)
	);
	?>
</div></div>
<?php
get_template_part( 'template-parts/optika/help' );
get_template_part( 'template-parts/optika/modal' );
get_footer();
