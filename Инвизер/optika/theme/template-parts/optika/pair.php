<?php
/**
 * Оптика: полоса «вторая половина пары уже выбрана». Показывает её js/optika.js.
 * Параметр pair: какой товар запомнен — frame (оправа) или glass (линзы для очков).
 *
 * @package maintheme
 */

$text = 'frame' === $args['pair']
	? 'Выберите к этой оправе линзы и нажмите «Заказать». Оправа уже будет в заявке.'
	: 'Выберите к этим линзам оправу и нажмите «Заказать». Линзы уже будут в заявке.';
?>
<div class="opt-pair" data-pair="<?php echo esc_attr( $args['pair'] ); ?>" hidden>
	<p><b class="opt-pair__name"></b><?php echo esc_html( $text ); ?></p>
	<button type="button" class="opt-reset opt-pair__off">Убрать</button>
</div>
