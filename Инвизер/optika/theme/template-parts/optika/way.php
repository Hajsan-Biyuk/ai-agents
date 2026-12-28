<?php
/**
 * Оптика: шаги «Как заказать» из «Настроек оптики».
 * Параметры: kind — frame (очки) или lens (линзы); wide — плашки во всю ширину, иначе блок в карточке товара;
 * delivery — выводить текст о доставке.
 *
 * @package maintheme
 */

$title = get_field( 'os_way_' . $args['kind'] . '_title', 'option' );
$steps = get_field( 'os_way_' . $args['kind'], 'option' );
if ( ! $title || ! $steps ) {
	return;
}

if ( empty( $args['wide'] ) ) :
	?>
	<div class="opt-box opt-box_steps">
		<h2 class="opt-box__title"><?php echo esc_html( $title ); ?></h2>
		<ol class="opt-steps">
			<?php foreach ( $steps as $step ) : ?>
				<li><b><?php echo esc_html( $step['title'] ); ?></b> <?php echo esc_html( $step['text'] ); ?></li>
			<?php endforeach; ?>
		</ol>
		<a class="btn-main" href="<?php echo esc_url( home_url( '/service/vrachebnyy-priem-i-diagnostika/' ) ); ?>">Записаться на проверку зрения</a>
	</div>
	<?php
	return;
endif;

$delivery = empty( $args['delivery'] ) ? '' : get_field( 'os_delivery', 'option' );
?>
<section class="opt-section">
	<div class="opt-head"><h2 class="opt-title"><?php echo esc_html( $title ); ?></h2></div>
	<ol class="opt-way opt-way_<?php echo count( $steps ); ?>">
		<?php foreach ( $steps as $step ) : ?>
			<li><?php echo optika_icon( $step['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><b><?php echo esc_html( $step['title'] ); ?></b><span><?php echo esc_html( $step['text'] ); ?></span></li>
		<?php endforeach; ?>
	</ol>
	<?php if ( $delivery ) : ?>
		<div class="opt-delivery"><?php echo wp_kses_post( $delivery ); ?></div>
	<?php endif; ?>
</section>
