<?php
/**
 * Оптика: блок «Не знаете, что выбрать?» с формой обратного звонка.
 *
 * @package maintheme
 */

$form   = optika_form_id( 'help' );
$title  = get_field( 'os_help_title', 'option' );
$points = array_filter( array( get_field( 'os_help_1', 'option' ), get_field( 'os_help_2', 'option' ) ) );
if ( ! $form || ! $title ) {
	return;
}
?>
<section class="consultation leaf-container opt-help">
	<div class="container"><div class="consultation__block"><div class="row">
		<div class="col-lg-5"><div class="consultation__content">
			<h2 class="consultation__title"><?php echo nl2br( esc_html( $title ) ); ?></h2>
			<?php if ( $points ) : ?>
				<ul><?php foreach ( $points as $point ) : ?><li><?php echo esc_html( $point ); ?></li><?php endforeach; ?></ul>
			<?php endif; ?>
		</div></div>
		<div class="col-lg-3"><div class="consultation__image opt-consult-pic"><?php echo optika_img( (int) get_field( 'os_help_image', 'option' ), 'medium_large' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div></div>
		<div class="col-lg-4"><div class="form-page">
			<div class="title-form">Помочь с выбором</div>
			<?php echo do_shortcode( '[contact-form-7 id="' . $form . '"]' ); ?>
		</div></div>
	</div></div></div>
</section>
