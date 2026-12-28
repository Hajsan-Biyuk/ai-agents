<?php
/**
 * Оптика: вкладки «Характеристики» и «Описание». Параметры: rows — строки характеристик, text — описание.
 *
 * @package maintheme
 */

?>
<div class="opt-box">
	<div class="opt-tabs" role="tablist">
		<button type="button" class="opt-tab" role="tab" id="t1" aria-controls="p1" aria-selected="true">Характеристики</button>
		<?php if ( $args['text'] ) : ?>
			<button type="button" class="opt-tab" role="tab" id="t2" aria-controls="p2" aria-selected="false" tabindex="-1">Описание</button>
		<?php endif; ?>
	</div>
	<div id="p1" role="tabpanel" aria-labelledby="t1"><?php optika_specs( $args['rows'] ); ?></div>
	<?php if ( $args['text'] ) : ?>
		<div id="p2" role="tabpanel" aria-labelledby="t2" hidden><?php echo wp_kses_post( $args['text'] ); ?></div>
	<?php endif; ?>
</div>
