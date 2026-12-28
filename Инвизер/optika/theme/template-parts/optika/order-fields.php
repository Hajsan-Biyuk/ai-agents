<?php
/**
 * Оптика: поля выбора в форме заказа (тег [optika_order]).
 * Имена с «_» Contact Form 7 не отправляет, выбор пишется в скрытые поля формы.
 *
 * @package maintheme
 */

$places = array_filter( array_column( (array) get_field( 'os_get', 'option' ), 'name' ) );
$places = array_merge( array_values( $places ), array( OPTIKA_DELIVERY ) );
$adding = array(
	'glass' => array( 'Линзы для очков', optika_lenses( 'glass' ), 'Посмотреть линзы в каталоге', optika_url( 'linzy/#dlya-ochkov' ) ),
	'frame' => array( 'Оправа', optika_frames(), 'Посмотреть оправы в каталоге', optika_url( 'opravy/' ) ),
);
?>
<div class="opt-order"><div class="opt-order__pic"></div><div><b class="opt-order__name"></b><span class="opt-order__price"></span></div></div>
<div class="opt-field opt-when" data-for="frame">
	<label class="opt-label" for="o-color">Цвет оправы</label>
	<select class="opt-select" id="o-color" name="_o-color"></select>
</div>
<fieldset class="opt-field opt-when" data-for="frame"><legend>Нужны линзы?</legend><div class="opt-options">
	<label><input type="radio" name="_o-frame-set" value="Только оправа" checked>Только оправа</label>
	<label><input type="radio" name="_o-frame-set" value="Оправа и линзы">Оправа и линзы</label>
</div></fieldset>
<fieldset class="opt-field opt-when" data-for="glass"><legend>Нужна оправа?</legend><div class="opt-options">
	<label><input type="radio" name="_o-glass-set" value="Только линзы" checked>Только линзы</label>
	<label><input type="radio" name="_o-glass-set" value="Линзы и оправа">Линзы и оправа</label>
</div></fieldset>
<?php foreach ( $adding as $type => $add ) : ?>
	<div class="opt-field opt-add" data-add="<?php echo esc_attr( $type ); ?>">
		<label class="opt-label" for="o-<?php echo esc_attr( $type ); ?>"><?php echo esc_html( $add[0] ); ?></label>
		<select class="opt-select" id="o-<?php echo esc_attr( $type ); ?>" name="_o-add-<?php echo esc_attr( $type ); ?>">
			<option value="Помочь с выбором">Помогите выбрать</option>
			<?php foreach ( $add[1] as $item ) : ?>
				<option value="<?php echo esc_attr( $item['name'] ); ?>"><?php echo esc_html( $item['name'] . ', ' . $item['price_text'] ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php if ( $add[1] ) : ?>
			<a class="opt-link opt-to-pair" href="<?php echo esc_url( $add[3] ); ?>"><?php echo esc_html( $add[2] ); ?></a>
		<?php endif; ?>
	</div>
<?php endforeach; ?>
<fieldset class="opt-field opt-recipe"><legend>Рецепт на линзы</legend><div class="opt-options">
	<label><input type="radio" name="_o-recipe" value="Есть" checked>Есть</label>
	<label><input type="radio" name="_o-recipe" value="Нет, нужна проверка зрения">Нет, нужна проверка зрения</label>
</div></fieldset>
<fieldset class="opt-field"><legend>Как получить</legend><div class="opt-options opt-options_3">
	<?php foreach ( $places as $i => $place ) : ?>
		<label><input type="radio" name="_o-get" value="<?php echo esc_attr( $place ); ?>"<?php echo OPTIKA_DELIVERY === $place ? ' data-delivery' : ''; ?><?php checked( 0, $i ); ?>><?php echo esc_html( $place ); ?></label>
	<?php endforeach; ?>
</div></fieldset>
