<?php
/**
 * Оптика: карточка оправы в списке. Атрибуты data-* читает фильтр в js/optika.js.
 *
 * @package maintheme
 */

$item   = $args['item'];
$tag    = 'h2' === $args['tag'] ? 'h2' : 'h3';
$gender = 'unisex' === $item['gender'] ? 'women men unisex' : $item['gender'];
$first  = $item['colors'] ? $item['colors'][0] : null;
?>
<article class="opt-card" data-gender="<?php echo esc_attr( $gender ); ?>" data-age="<?php echo esc_attr( implode( ' ', $item['ages'] ) ); ?>" data-size="<?php echo esc_attr( $item['size'] ); ?>" data-type="<?php echo esc_attr( $item['frame_type'] ); ?>" data-material="<?php echo esc_attr( $item['material'] ); ?>" data-color="<?php echo esc_attr( implode( ' ', array_column( $item['colors'], 'key' ) ) ); ?>" data-brand="<?php echo esc_attr( $item['brand_slug'] ); ?>" data-price="<?php echo (int) $item['price']; ?>">
	<div class="opt-card__image"><?php echo $first ? optika_img( $first['front'], 'medium_large', $item['title'] . ', ' . $first['name'] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
	<span class="opt-card__brand"><?php echo esc_html( $item['brand'] ); ?></span>
	<<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput ?> class="opt-card__name"><a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['model'] ); ?></a></<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<span class="opt-card__meta"><?php echo esc_html( $item['meta'] ); ?></span>
	<div class="opt-card__bottom">
		<span class="opt-price"><?php echo esc_html( $item['price_text'] ); ?></span>
		<span class="opt-dots">
			<?php foreach ( $item['colors'] as $color ) : ?>
				<i style="--c:<?php echo esc_attr( $color['hex'] ); ?>" data-color="<?php echo esc_attr( $color['key'] ); ?>" data-image="<?php echo esc_url( $color['image'] ); ?>" title="<?php echo esc_attr( $color['name'] ); ?>"></i>
			<?php endforeach; ?>
		</span>
	</div>
	<?php optika_buy( $item, 'opt-buy' ); ?>
</article>
