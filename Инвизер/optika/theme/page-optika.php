<?php
/**
 * Template Name: Оптика
 *
 * Тексты и картинки — поля этой страницы и «Настройки оптики», товары — разделы «Оправы» и «Линзы».
 * Блок без заголовка или без наполнения не выводится.
 *
 * @package maintheme
 */

get_header();
$frames   = optika_main_items( optika_frames() );
$lenses   = optika_main_items( optika_lenses() );
$h1       = get_field( 'opt_h1' );
$sub      = get_field( 'opt_sub' );
$pictures = get_field( 'opt_hero_images' );
$buttons  = array_filter(
	array(
		'opravy/' => get_field( 'opt_btn_frames' ),
		'linzy/'  => get_field( 'opt_btn_lenses' ),
	)
);
$sections = array(
	'opravy/' => get_field( 'opt_sec_frames' ),
	'linzy/'  => get_field( 'opt_sec_lenses' ),
);
$tiles    = array();
foreach ( array_keys( optika_genders() ) as $gender ) {
	$tiles[ $gender ] = get_field( 'opt_for_' . $gender );
}
$filled   = function ( $block ) {
	return ! empty( $block['title'] );
};
$sections = array_filter( $sections, $filled );
$tiles    = array_filter( $tiles, $filled );
$faq      = get_field( 'opt_faq' );
$read     = get_field( 'opt_read' );
?>
<div class="opt-page"><div class="container">
	<?php optika_crumbs( array( get_the_title() => '' ) ); ?>
	<div class="billbord-page"><div class="row align-items-center">
		<div class="col-lg-7"><div class="billbord-page__content">
			<h1 class="title-section"><?php echo esc_html( $h1 ? $h1 : get_the_title() ); ?></h1>
			<?php if ( $sub ) : ?>
				<p class="billbord-page__sub"><?php echo esc_html( $sub ); ?></p>
			<?php endif; ?>
			<?php if ( $buttons ) : ?>
				<div class="opt-hero__buttons">
					<?php foreach ( $buttons as $path => $text ) : ?>
						<a href="<?php echo esc_url( optika_url( $path ) ); ?>" class="btn-main<?php echo 'linzy/' === $path ? ' btn-main_dark' : ''; ?>"><?php echo esc_html( $text ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div></div>
		<?php if ( $pictures ) : ?>
			<div class="col-lg-5"><div class="opt-hero-pic">
				<?php foreach ( array_slice( $pictures, 0, 4 ) as $picture ) : ?>
					<span><?php echo optika_img( $picture, 'medium_large', '', 'eager' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<?php endforeach; ?>
			</div></div>
		<?php endif; ?>
	</div></div>

	<?php if ( $sections ) : ?>
		<section class="opt-section"><div class="opt-sections">
			<?php foreach ( $sections as $path => $block ) : ?>
				<a class="opt-section-card" href="<?php echo esc_url( optika_url( $path ) ); ?>"><span><b><?php echo esc_html( $block['title'] ); ?></b><?php echo esc_html( $block['text'] ); ?></span><?php echo optika_img( $block['image'], 'medium_large' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			<?php endforeach; ?>
		</div></section>
	<?php endif; ?>

	<?php if ( get_field( 'opt_for_title' ) && $tiles ) : ?>
		<section class="opt-section">
			<div class="opt-head"><h2 class="opt-title"><?php the_field( 'opt_for_title' ); ?></h2></div>
			<div class="opt-for">
				<?php foreach ( $tiles as $gender => $tile ) : ?>
					<a class="opt-age" href="<?php echo esc_url( optika_url( 'opravy/#gender=' . $gender ) ); ?>"><?php echo optika_img( $tile['image'], 'medium_large' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><b><?php echo esc_html( $tile['title'] ); ?></b>Смотреть оправы</a>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( get_field( 'opt_frames_title' ) && $frames ) : ?>
		<section class="opt-section">
			<div class="opt-head"><h2 class="opt-title"><?php the_field( 'opt_frames_title' ); ?></h2><a class="opt-link" href="<?php echo esc_url( optika_url( 'opravy/' ) ); ?>">Все оправы</a></div>
			<div class="opt-grid"><?php optika_cards( $frames ); ?></div>
		</section>
	<?php endif; ?>

	<?php if ( get_field( 'opt_lenses_title' ) && $lenses ) : ?>
		<section class="opt-section">
			<div class="opt-head"><h2 class="opt-title"><?php the_field( 'opt_lenses_title' ); ?></h2><a class="opt-link" href="<?php echo esc_url( optika_url( 'linzy/' ) ); ?>">Все линзы</a></div>
			<div class="opt-grid"><?php optika_cards( $lenses, 'h3', true ); ?></div>
		</section>
	<?php endif; ?>

	<?php
	get_template_part(
		'template-parts/optika/way',
		null,
		array(
			'kind'     => 'frame',
			'wide'     => true,
			'delivery' => true,
		)
	);
	?>

	<?php if ( get_field( 'opt_faq_title' ) && $faq ) : ?>
		<section class="opt-section">
			<div class="opt-head"><h2 class="opt-title"><?php the_field( 'opt_faq_title' ); ?></h2></div>
			<?php foreach ( $faq as $row ) : ?>
				<div class="item-question">
					<button type="button" class="item-question__head" aria-expanded="false"><?php echo esc_html( $row['question'] ); ?><i></i></button>
					<div class="item-question__content"><?php echo wp_kses_post( $row['answer'] ); ?></div>
				</div>
			<?php endforeach; ?>
		</section>
	<?php endif; ?>

	<?php if ( get_field( 'opt_read_title' ) && $read ) : ?>
		<section>
			<div class="opt-head"><h2 class="opt-title"><?php the_field( 'opt_read_title' ); ?></h2></div>
			<div class="opt-articles">
				<?php foreach ( $read as $article ) : ?>
					<a href="<?php echo esc_url( get_permalink( $article ) ); ?>"><?php echo esc_html( get_the_title( $article ) ); ?></a>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>
</div></div>
<?php
get_template_part( 'template-parts/optika/help' );
get_template_part( 'template-parts/optika/modal' );
get_footer();
