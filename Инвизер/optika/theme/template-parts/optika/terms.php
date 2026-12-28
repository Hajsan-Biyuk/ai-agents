<?php
/**
 * Оптика: адреса и доставка в карточке товара. Параметр label — подпись адресов.
 *
 * @package maintheme
 */

$rows = array_filter(
	array(
		$args['label'] => get_field( 'os_address', 'option' ),
		'Доставка'     => get_field( 'os_delivery_short', 'option' ),
	)
);
if ( ! $rows ) {
	return;
}
?>
<ul class="opt-terms">
	<?php foreach ( $rows as $label => $text ) : ?>
		<li><b><?php echo esc_html( $label ); ?></b><span><?php echo esc_html( $text ); ?></span></li>
	<?php endforeach; ?>
</ul>
