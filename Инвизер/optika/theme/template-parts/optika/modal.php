<?php
/**
 * Оптика: окно заказа. Одно на все страницы раздела, товар подставляет js/optika.js.
 *
 * @package maintheme
 */

$form = optika_form_id( 'order' );
if ( ! $form ) {
	return;
}
?>
<dialog class="opt-modal" aria-labelledby="opt-modal-title" data-fail="<?php echo esc_attr( get_field( 'os_fail', 'option' ) ); ?>">
	<div class="form-page">
		<button type="button" class="opt-modal__close opt-close" aria-label="Закрыть">×</button>
		<div class="title-form" id="opt-modal-title">Ваш заказ</div>
		<?php echo do_shortcode( '[contact-form-7 id="' . $form . '"]' ); ?>
		<div class="opt-done" hidden role="status">
			<?php echo wp_kses_post( get_field( 'os_done', 'option' ) ); ?>
			<button type="button" class="btn-main opt-close">Хорошо</button>
		</div>
	</div>
</dialog>
