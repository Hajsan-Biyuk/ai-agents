<?php
/**
 * Оптика: карточка линз в списке.
 *
 * @package maintheme
 */

$item = $args['item'];
?>
<article class="opt-card">
	<div class="opt-card__image"><?php echo $item['photos'] ? optika_img( $item['photos'][0], 'medium_large', $item['title'] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
	<?php if ( $args['kind'] ) : ?>
		<span class="opt-card__brand"><?php echo esc_html( $item['kind_label'] ); ?></span>
	<?php endif; ?>
	<h3 class="opt-card__name"><a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a></h3>
	<span class="opt-card__meta"><?php echo esc_html( $item['note'] ); ?></span>
	<div class="opt-card__bottom"><span class="opt-price"><?php echo esc_html( $item['price_text'] ); ?></span></div>
	<?php optika_buy( $item, 'opt-buy' ); ?>
</article>
