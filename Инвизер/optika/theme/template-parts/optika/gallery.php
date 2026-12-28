<?php
/**
 * Оптика: галерея товара. Параметры: photos — список [ID, подпись миниатюры, alt], scheme — оправа для схемы
 * размеров или null, hidden — набор другого цвета, пока скрыт.
 *
 * @package maintheme
 */

$photos = $args['photos'];
$scheme = $args['scheme'];
$count  = count( $photos ) + ( $scheme ? 1 : 0 );
?>
<div class="opt-gallery"<?php echo $args['hidden'] ? ' hidden' : ''; ?>>
	<div class="opt-gallery__main">
		<?php foreach ( $photos as $i => $photo ) : ?>
			<div class="opt-slide"<?php echo $i ? ' hidden' : ''; ?>><?php echo optika_img( $photo[0], 'large', $photo[2], $i || $args['hidden'] ? 'lazy' : 'eager' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<?php endforeach; ?>
		<?php if ( $scheme ) : ?>
			<div class="opt-slide opt-slide_scheme"<?php echo $photos ? ' hidden' : ''; ?>><?php get_template_part( 'template-parts/optika/scheme', null, $scheme ); ?></div>
		<?php endif; ?>
	</div>
	<?php if ( $count > 1 ) : ?>
		<div class="opt-gallery__thumbs">
			<?php foreach ( $photos as $i => $photo ) : ?>
				<button type="button" class="opt-thumb" aria-pressed="<?php echo $i ? 'false' : 'true'; ?>" aria-label="<?php echo esc_attr( $photo[1] ); ?>"><?php echo optika_img( $photo[0], 'medium' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			<?php endforeach; ?>
			<?php if ( $scheme ) : ?>
				<button type="button" class="opt-thumb" aria-pressed="false" aria-label="Схема размеров"><?php get_template_part( 'template-parts/optika/scheme', null, $scheme ); ?></button>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>
