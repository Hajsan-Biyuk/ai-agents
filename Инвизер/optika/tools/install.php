<?php
/**
 * Установщик раздела «Оптика». Запуск из корня сайта, когда файлы темы уже залиты:
 *   wp eval-file install.php            — поля ACF, страницы, тексты, формы, SEO, поиск
 *   wp eval-file install.php links      — переходы на раздел (ТЗ, раздел 3), делать последним шагом
 *   wp eval-file install.php export     — напечатать группы полей в JSON
 *
 * Повторный запуск безопасен: заполненные в админке тексты не перезаписываются, дублей не будет.
 *
 * @package maintheme
 */

if ( ! function_exists( 'optika_frames' ) || ! function_exists( 'acf_import_field_group' ) ) {
	exit( "Нет файлов раздела в теме или ACF PRO\n" );
}
$optika_mode = isset( $args[0] ) ? $args[0] : 'install';

// Без администратора WordPress вырежет из текстов разрешённый HTML (видео и т. п. в статье).
$optika_admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID' ) );
wp_set_current_user( $optika_admins[0]->ID );
kses_remove_filters();

/* ---------- Поля ACF ---------- */

/** Поле ACF. Ключ собирается из имени: field_opt_{key}. */
function oi_field( $key, $name, $label, $type, $hint = '', $more = array() ) {
	return $more + array(
		'key'          => 'field_opt_' . $key,
		'name'         => $name,
		'label'        => $label,
		'type'         => $type,
		'instructions' => $hint,
		'required'     => 0,
	);
}
function oi_tab( $key, $label ) {
	return oi_field( 'tab_' . $key, '', $label, 'tab' );
}
function oi_when( $field, $value ) {
	return array( 'conditional_logic' => array( array( array( 'field' => 'field_opt_' . $field, 'operator' => '==', 'value' => $value ) ) ) );
}
function oi_select( $choices ) {
	return array( 'required' => 1, 'choices' => $choices, 'allow_null' => 1, 'placeholder' => 'Выберите', 'return_format' => 'value' );
}
function oi_width( $percent ) {
	return array( 'wrapper' => array( 'width' => (string) $percent, 'class' => '', 'id' => '' ) );
}

function oi_groups() {
	$req     = array( 'required' => 1 );
	$mm      = array( 'required' => 1, 'min' => 1, 'max' => 200, 'step' => 1, 'append' => 'мм' ) + oi_width( 33 );
	$price   = array( 'required' => 1, 'min' => 1, 'step' => 1, 'append' => '₽' );
	$text    = array( 'required' => 1, 'tabs' => 'all', 'toolbar' => 'basic', 'media_upload' => 0 );
	$photo   = array( 'return_format' => 'id', 'preview_size' => 'medium', 'library' => 'all', 'mime_types' => 'webp, jpg, jpeg, png' );
	$dict    = array( 'field_type' => 'select', 'add_term' => 1, 'save_terms' => 1, 'load_terms' => 1, 'return_format' => 'object', 'allow_null' => 1 );
	$yes     = array( 'ui' => 1, 'ui_on_text' => 'Да', 'ui_off_text' => 'Нет', 'default_value' => 0 );
	$order   = array( 'step' => 1, 'min' => 0 );
	$about   = 'Фото: формат WebP, от 1200×900, соотношение сторон 4:3, светлый фон.';
	$contact = oi_when( 'lens_kind', 'contact' );
	$glass   = oi_when( 'lens_kind', 'glass' );
	$labels  = function ( $list, $i = 0 ) {
		return array_map(
			function ( $row ) use ( $i ) {
				return is_array( $row ) ? mb_strtolower( $row[ $i ] ) : mb_strtolower( $row );
			},
			$list
		);
	};
	$location = function ( $param, $value ) {
		return array( array( array( 'param' => $param, 'operator' => '==', 'value' => $value ) ) );
	};
	$steps    = function ( $key, $name ) use ( $req ) {
		return oi_field(
			$key,
			$name,
			'Шаги',
			'repeater',
			'Один шаг — одна строка, от 3 до 6 строк. Порядок меняется перетаскиванием.',
			array(
				'layout'       => 'table',
				'button_label' => 'Добавить шаг',
				'max'          => 6,
				'sub_fields'   => array(
					oi_field( $key . '_step_title', 'title', 'Название', 'text', 'Например: Мы перезвоним', $req ),
					oi_field( $key . '_step_text', 'text', 'Текст', 'textarea', 'Например: Уточним наличие и ответим на вопросы.', array( 'rows' => 2 ) + $req ),
					oi_field(
						$key . '_step_icon',
						'icon',
						'Рисунок',
						'select',
						'Рисунок на плашке шага',
						array( 'choices' => array( 'glasses' => 'очки', 'phone' => 'телефон', 'recipe' => 'рецепт', 'lenses' => 'линзы', 'bag' => 'пакет' ), 'default_value' => 'glasses', 'return_format' => 'value' )
					),
				),
			)
		);
	};
	$block    = function ( $key, $label, $title, $with_text ) use ( $photo ) {
		$sub = array( oi_field( $key . '_title', 'title', 'Название', 'text', 'Например: ' . $title . '. Пустое название убирает блок с сайта', oi_width( $with_text ? 30 : 50 ) ) );
		if ( $with_text ) {
			$sub[] = oi_field( $key . '_text', 'text', 'Пояснение', 'text', 'Одна короткая строка, например: Женские, мужские и детские', oi_width( 40 ) );
		}
		$sub[] = oi_field( $key . '_image', 'image', 'Изображение', 'image', 'Лучше PNG или WebP с прозрачным фоном, ширина от 440', $photo + oi_width( $with_text ? 30 : 50 ) );
		return oi_field( $key, $key, $label, 'group', '', array( 'layout' => 'block', 'sub_fields' => $sub ) );
	};

	$frame = array(
		oi_tab( 'frame_main', 'Основное' ),
		oi_field( 'frame_brand', 'frame_brand', 'Бренд', 'taxonomy', 'Выберите из списка. Нового бренда нет — нажмите «+» справа. Название товара соберётся само: «Бренд Модель»', $req + $dict + array( 'taxonomy' => 'optika_brand' ) + oi_width( 33 ) ),
		oi_field( 'frame_model', 'frame_model', 'Модель', 'text', 'Например: N 4021', $req + oi_width( 33 ) ),
		oi_field( 'frame_sku', 'frame_sku', 'Артикул', 'text', 'Например: A-1024. Приходит менеджеру в заявке', $req + oi_width( 34 ) ),
		oi_field( 'frame_price', 'frame_price', 'Цена', 'number', 'Целое число без пробелов, например: 7900', $price + oi_width( 33 ) ),
		oi_field( 'frame_gender', 'frame_gender', 'Для кого', 'select', 'Унисекс виден и в женских, и в мужских', oi_select( $labels( optika_genders() ) ) + oi_width( 33 ) ),
		oi_field( 'frame_age', 'frame_age', 'Возраст ребёнка', 'checkbox', 'Отметьте все подходящие. Например: 0–3 и 4–7 на сайте станут «0–7 лет»', $req + array( 'choices' => $labels( optika_ages() ), 'layout' => 'horizontal', 'return_format' => 'value' ) + oi_when( 'frame_gender', 'kids' ) + oi_width( 34 ) ),
		oi_field( 'frame_colors', 'frame_colors', 'Цвета', 'repeater', 'Одна строка — один цвет со своими фото. Первый цвет показывается в каталоге. ' . $about, $req + array(
			'min'          => 1,
			'layout'       => 'block',
			'button_label' => 'Добавить цвет',
			'sub_fields'   => array(
				oi_field( 'color_key', 'color', 'Цвет для фильтра', 'select', 'Самый близкий из списка', oi_select( $labels( optika_colors() ) ) + oi_width( 50 ) ),
				oi_field( 'color_hex', 'hex', 'Оттенок кружка', 'color_picker', 'Например: #33343a. Пусто — обычный оттенок этого цвета', oi_width( 50 ) ),
				oi_field( 'color_front', 'front', 'Фото спереди', 'image', 'Обязательное', $req + $photo + oi_width( 33 ) ),
				oi_field( 'color_side', 'side', 'Фото сбоку', 'image', 'Если есть', $photo + oi_width( 33 ) ),
				oi_field( 'color_face', 'face', 'Фото на лице', 'image', 'Если есть', $photo + oi_width( 34 ) ),
			),
		) ),
		oi_field( 'frame_desc', 'frame_desc', 'Описание', 'wysiwyg', 'Вкладка «Описание» в карточке: 2–3 предложения. Например: Лёгкая оправа из пластика, форма панто.', $text ),
		oi_tab( 'frame_specs', 'Характеристики' ),
		oi_field( 'frame_lens_width', 'frame_lens_width', 'Ширина линзы', 'number', 'Первое число на заушнике, например: 50. По нему считается размер в фильтре', $mm ),
		oi_field( 'frame_bridge', 'frame_bridge', 'Переносица', 'number', 'Второе число на заушнике, например: 19', $mm ),
		oi_field( 'frame_temple', 'frame_temple', 'Длина заушника', 'number', 'Третье число на заушнике, например: 145', $mm ),
		oi_field( 'frame_type', 'frame_type', 'Тип оправы', 'select', 'Например: ободковая — линза закрыта оправой со всех сторон', oi_select( $labels( optika_types() ) ) + oi_width( 33 ) ),
		oi_field( 'frame_shape', 'frame_shape', 'Форма', 'taxonomy', 'Например: панто. Новую форму можно добавить кнопкой «+»', $dict + array( 'taxonomy' => 'optika_shape' ) + oi_width( 33 ) ),
		oi_field( 'frame_country', 'frame_country', 'Страна производителя', 'text', 'Например: Испания. Пусто — строка на сайте не выводится', oi_width( 34 ) ),
		oi_field( 'frame_material', 'frame_material', 'Материал', 'select', 'По нему работает фильтр', oi_select( $labels( optika_materials() ) ) + oi_width( 33 ) ),
		oi_field( 'frame_material_note', 'frame_material_note', 'Материал, уточнение', 'text', 'Например: SILIFLEX. На сайте показывается вместо общего названия материала', oi_width( 67 ) ),
		oi_tab( 'frame_show', 'Показ на сайте' ),
		oi_field( 'frame_on_main', 'frame_on_main', 'Показывать на странице «Оптика»', 'true_false', 'Там 4 оправы. Отмечено меньше — добавятся первые по порядку', $yes + oi_width( 50 ) ),
		oi_field( 'frame_order', 'frame_order', 'Порядок', 'number', 'Меньше число — выше в списке, например: 10. Без числа — после пронумерованных, новые выше', $order + oi_width( 50 ) ),
	);

	$lens = array(
		oi_tab( 'lens_main', 'Основное' ),
		oi_field( 'lens_kind', 'lens_kind', 'Вид', 'select', 'От вида зависят остальные поля', oi_select( array( 'contact' => 'контактные', 'glass' => 'для очков' ) ) + oi_width( 33 ) ),
		oi_field( 'lens_note', 'lens_note', 'Короткое пояснение', 'text', 'Строка под названием, до 60 знаков. Например: 30 штук в упаковке', $req + array( 'maxlength' => 60 ) + oi_width( 67 ) ),
		oi_field( 'lens_sku', 'lens_sku', 'Артикул', 'text', 'Например: L-205. Для контактных линз обязателен', oi_width( 33 ) ),
		oi_field( 'lens_price', 'lens_price', 'Цена', 'number', 'Целое число без пробелов, например: 2100', $price + oi_width( 33 ) ),
		oi_field( 'lens_from', 'lens_from', 'Цена «от»', 'true_false', 'Включите, если это наименьшая цена: на сайте будет «от 2 500 ₽». Обычно нужно линзам для очков', $yes + oi_width( 34 ) ),
		oi_field( 'lens_photos', 'lens_photos', 'Фото', 'gallery', 'Минимум одно, первое показывается в каталоге. ' . $about, $req + array( 'min' => 1, 'insert' => 'append' ) + $photo ),
		oi_field( 'lens_desc', 'lens_desc', 'Описание', 'wysiwyg', 'Вкладка «Описание» в карточке: 2–3 предложения. Например: Линзы надевают утром и выбрасывают вечером.', $text ),
		oi_tab( 'lens_specs', 'Характеристики' ),
		oi_field( 'lens_brand', 'lens_brand', 'Бренд, производитель', 'text', 'Например: Acuvue', $req + oi_width( 50 ) ),
		oi_field( 'lens_material', 'lens_material', 'Материал', 'text', 'Например: силикон-гидрогель или поликарбонат', $req + oi_width( 50 ) ),
		oi_field( 'lens_replace', 'lens_replace', 'Срок замены', 'text', 'Например: Каждый день', $req + $contact + oi_width( 50 ) ),
		oi_field( 'lens_pack', 'lens_pack', 'Штук в упаковке', 'number', 'Например: 30', $req + array( 'min' => 1, 'step' => 1 ) + $contact + oi_width( 50 ) ),
		oi_field( 'lens_power', 'lens_power', 'Оптическая сила', 'text', 'Например: От −0,50 до −6,00', $req + $contact + oi_width( 34 ) ),
		oi_field( 'lens_radius', 'lens_radius', 'Радиус кривизны', 'text', 'Только число, например: 8,6', $req + array( 'append' => 'мм' ) + $contact + oi_width( 33 ) ),
		oi_field( 'lens_diameter', 'lens_diameter', 'Диаметр', 'text', 'Только число, например: 14,2', $req + array( 'append' => 'мм' ) + $contact + oi_width( 33 ) ),
		oi_field( 'lens_index', 'lens_index', 'Индекс преломления', 'text', 'Например: 1,59', $req + $glass + oi_width( 33 ) ),
		oi_field( 'lens_coating', 'lens_coating', 'Покрытие', 'text', 'Например: Упрочняющее', $req + $glass + oi_width( 33 ) ),
		oi_field( 'lens_purpose', 'lens_purpose', 'Назначение', 'text', 'Например: Близорукость, дальнозоркость, астигматизм', $req + $glass + oi_width( 34 ) ),
		oi_tab( 'lens_show', 'Показ на сайте' ),
		oi_field( 'lens_on_main', 'lens_on_main', 'Показывать на странице «Оптика»', 'true_false', 'Там 4 вида линз. Отмечено меньше — добавятся первые по порядку', $yes + oi_width( 50 ) ),
		oi_field( 'lens_order', 'lens_order', 'Порядок', 'number', 'Меньше число — выше в списке, например: 10. Без числа — после пронумерованных, новые выше', $order + oi_width( 50 ) ),
	);

	$h1   = 'Главный заголовок страницы. Пусто — выведется название страницы. Например: ';
	$hide = 'Пустой заголовок убирает блок с сайта. Например: ';
	$main = array(
		oi_tab( 'main_hero', 'Баннер' ),
		oi_field( 'main_h1', 'opt_h1', 'Заголовок H1', 'text', $h1 . 'Оптика в Симферополе', oi_width( 50 ) ),
		oi_field( 'main_sub', 'opt_sub', 'Подзаголовок', 'text', 'Одна строка под заголовком. Например: Оправы и линзы для взрослых и детей', oi_width( 50 ) ),
		oi_field( 'main_btn_frames', 'opt_btn_frames', 'Кнопка к оправам', 'text', 'Ведёт на список оправ. Например: Выбрать оправу', oi_width( 50 ) ),
		oi_field( 'main_btn_lenses', 'opt_btn_lenses', 'Кнопка к линзам', 'text', 'Ведёт на список линз. Например: Выбрать линзы', oi_width( 50 ) ),
		oi_field( 'main_hero_images', 'opt_hero_images', 'Изображения справа', 'gallery', '4 картинки оправ на белом или прозрачном фоне, ширина от 440', array( 'max' => 4, 'insert' => 'append' ) + $photo ),
		oi_tab( 'main_sections', 'Плашки разделов' ),
		$block( 'opt_sec_frames', 'Плашка «Оправы»', 'Оправы', true ),
		$block( 'opt_sec_lenses', 'Плашка «Линзы»', 'Линзы', true ),
		oi_tab( 'main_for', 'Выберите оправу' ),
		oi_field( 'main_for_title', 'opt_for_title', 'Заголовок блока', 'text', $hide . 'Выберите оправу' ),
		$block( 'opt_for_women', 'Плитка «Женские»', 'Женские', false ),
		$block( 'opt_for_men', 'Плитка «Мужские»', 'Мужские', false ),
		$block( 'opt_for_unisex', 'Плитка «Унисекс»', 'Унисекс', false ),
		$block( 'opt_for_kids', 'Плитка «Детские»', 'Детские', false ),
		oi_tab( 'main_catalog', 'Товары' ),
		oi_field( 'main_frames_title', 'opt_frames_title', 'Заголовок блока с оправами', 'text', $hide . 'Оправы в каталоге. Сами товары отмечаются в карточке оправы: «Показывать на странице „Оптика“»' ),
		oi_field( 'main_lenses_title', 'opt_lenses_title', 'Заголовок блока с линзами', 'text', $hide . 'Линзы в каталоге. Сами товары отмечаются в карточке линз' ),
		oi_tab( 'main_faq', 'Частые вопросы' ),
		oi_field( 'main_faq_title', 'opt_faq_title', 'Заголовок блока', 'text', $hide . 'Частые вопросы' ),
		oi_field( 'main_faq', 'opt_faq', 'Вопросы', 'repeater', 'Одна строка — один вопрос с ответом, число любое', array(
			'layout'       => 'block',
			'button_label' => 'Добавить вопрос',
			'sub_fields'   => array(
				oi_field( 'main_faq_q', 'question', 'Вопрос', 'text', 'Например: Можно ли примерить оправу до покупки?', $req ),
				oi_field( 'main_faq_a', 'answer', 'Ответ', 'wysiwyg', 'Например: Да. Оставьте заявку, и мы согласуем время примерки.', $text ),
			),
		) ),
		oi_tab( 'main_read', 'Полезно прочитать' ),
		oi_field( 'main_read_title', 'opt_read_title', 'Заголовок блока', 'text', $hide . 'Полезно прочитать' ),
		oi_field( 'main_read', 'opt_read', 'Статьи', 'relationship', 'До 3 статей блога: выберите слева, порядок меняется справа', array( 'post_type' => array( 'post' ), 'filters' => array( 'search', 'taxonomy' ), 'max' => 3, 'return_format' => 'id' ) ),
	);

	$frames_page = array(
		oi_field( 'frames_h1', 'opt_h1', 'Заголовок H1', 'text', $h1 . 'Оправы для очков' ),
		oi_field( 'frames_lead', 'opt_lead', 'Вводный текст', 'textarea', 'Одно-два предложения под заголовком. Например: Женские, мужские и детские модели.', array( 'rows' => 3 ) ),
	);
	$lenses_page = array(
		oi_field( 'lenses_h1', 'opt_h1', 'Заголовок H1', 'text', $h1 . 'Контактные линзы и линзы для очков' ),
		oi_field( 'lenses_lead', 'opt_lead', 'Вводный текст', 'textarea', 'Одно-два предложения под заголовком. Например: Линзы подбираем по рецепту.', array( 'rows' => 3 ) ),
		oi_field( 'lenses_contact_title', 'opt_contact_title', 'Заголовок раздела контактных линз', 'text', 'Например: Контактные линзы. Раздел без товаров скрывается сам', oi_width( 50 ) ),
		oi_field( 'lenses_glass_title', 'opt_glass_title', 'Заголовок раздела линз для очков', 'text', 'Например: Линзы для очков. Раздел без товаров скрывается сам', oi_width( 50 ) ),
		oi_field( 'lenses_glass_note', 'opt_glass_note', 'Примечание под линзами для очков', 'text', 'Например: Окончательная цена зависит от рецепта и выбранной оправы.' ),
	);

	$settings = array(
		oi_tab( 'os_way_frame', 'Как заказать очки' ),
		oi_field( 'os_way_frame_title', 'os_way_frame_title', 'Заголовок', 'text', 'Страница «Оптика» и карточки оправ. ' . $hide . 'Как заказать очки' ),
		$steps( 'os_way_frame', 'os_way_frame' ),
		oi_tab( 'os_way_lens', 'Как заказать линзы' ),
		oi_field( 'os_way_lens_title', 'os_way_lens_title', 'Заголовок', 'text', 'Страница «Линзы» и карточки линз. ' . $hide . 'Как заказать линзы' ),
		$steps( 'os_way_lens', 'os_way_lens' ),
		oi_tab( 'os_get', 'Адреса и доставка' ),
		oi_field( 'os_address', 'os_address', 'Адреса примерки и самовывоза', 'text', 'Карточки товаров. Например: Мичурина, 14 и Белоглинка, Парковая, 2, корп. 3' ),
		oi_field( 'os_delivery_short', 'os_delivery_short', 'Короткий текст о доставке', 'text', 'Карточки товаров. Например: По Крыму, от 10 000 ₽ бесплатно' ),
		oi_field( 'os_delivery', 'os_delivery', 'Текст о доставке под шагами', 'wysiwyg', 'Страница «Оптика». Второй строкой здесь же можно добавить предупреждение или ссылку на правила продажи', array( 'required' => 0 ) + $text ),
		oi_field( 'os_get', 'os_get', 'Варианты «Как получить»', 'repeater', 'Форма заказа. «Доставка по Крыму» добавится последней сама, вводить её не нужно', array(
			'layout'       => 'table',
			'button_label' => 'Добавить вариант',
			'sub_fields'   => array( oi_field( 'os_get_name', 'name', 'Название', 'text', 'Например: Клиника на Мичурина, 14', $req ) ),
		) ),
		oi_tab( 'os_notes', 'Тексты под ценой' ),
		oi_field( 'os_note_frame', 'os_note_frame', 'Под ценой оправы', 'text', 'Например: Цена за оправу. Стоимость линз рассчитаем по рецепту.' ),
		oi_field( 'os_note_contact', 'os_note_contact', 'Под ценой контактных линз', 'text', 'Например: Цена за упаковку.' ),
		oi_field( 'os_note_glass', 'os_note_glass', 'Под ценой линз для очков', 'text', 'Например: Окончательная цена зависит от рецепта и оправы.' ),
		oi_tab( 'os_messages', 'Сообщения формы заказа' ),
		oi_field( 'os_done', 'os_done', 'После отправки заявки', 'wysiwyg', 'Например: Заявка отправлена. Мы перезвоним в рабочее время.', $text ),
		oi_field( 'os_fail', 'os_fail', 'При ошибке отправки', 'text', 'Например: Не удалось отправить заявку. Позвоните нам: +7 (978) 977-03-03', $req ),
		oi_tab( 'os_help', 'Не знаете, что выбрать?' ),
		oi_field( 'os_help_title', 'os_help_title', 'Заголовок', 'textarea', 'Низ страниц «Оптика», «Оправы», «Линзы». Пустой заголовок убирает блок. Перенос строки сохраняется', array( 'rows' => 2 ) ),
		oi_field( 'os_help_1', 'os_help_1', 'Первый пункт списка', 'text', 'Например: Оставьте имя и телефон' ),
		oi_field( 'os_help_2', 'os_help_2', 'Второй пункт списка', 'text', 'Например: Мы перезвоним и поможем с выбором' ),
		oi_field( 'os_help_btn', 'os_help_btn', 'Текст кнопки', 'text', 'Например: Перезвоните мне', $req + oi_width( 50 ) ),
		oi_field( 'os_help_image', 'os_help_image', 'Изображение', 'image', 'Между текстом и формой. Лучше с прозрачным фоном, ширина от 440', $photo + oi_width( 50 ) ),
	);

	$page_screen = array( 'hide_on_screen' => array( 'the_content', 'excerpt', 'discussion', 'comments', 'featured_image' ) );
	$groups      = array(
		array( 'group_opt_frame', 'Оптика: карточка оправы', $location( 'post_type', 'optika_frame' ), $frame, array() ),
		array( 'group_opt_lens', 'Оптика: карточка линз', $location( 'post_type', 'optika_lens' ), $lens, array() ),
		array( 'group_opt_main', 'Оптика: страница «Оптика»', $location( 'page_template', 'page-optika.php' ), $main, $page_screen ),
		array( 'group_opt_frames', 'Оптика: страница «Оправы»', $location( 'page_template', 'page-opravy.php' ), $frames_page, $page_screen ),
		array( 'group_opt_lenses', 'Оптика: страница «Линзы»', $location( 'page_template', 'page-linzy.php' ), $lenses_page, $page_screen ),
		array( 'group_opt_settings', 'Оптика: настройки', $location( 'options_page', 'optika-settings' ), $settings, array() ),
	);
	return array_map(
		function ( $g ) {
			return $g[4] + array( 'key' => $g[0], 'title' => $g[1], 'location' => $g[2], 'fields' => $g[3], 'position' => 'normal', 'style' => 'default', 'label_placement' => 'top', 'instruction_placement' => 'label', 'active' => true, 'menu_order' => 0 );
		},
		$groups
	);
}

/** Заполнить поле, если в админке оно ещё пустое. */
function oi_fill( $key, $value, $where ) {
	$field = acf_get_field( 'field_opt_' . $key );
	$now   = get_field( $field['name'], $where, false );
	if ( empty( $now ) ) {
		update_field( 'field_opt_' . $key, $value, $where );
	}
}

/** Страница по адресу; нет — создаём. */
function oi_page( $path, $title, $template ) {
	$page = get_page_by_path( $path );
	$id   = $page ? $page->ID : wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => $title,
			'post_name'   => basename( $path ),
			'post_parent' => dirname( $path ) !== '.' ? get_page_by_path( dirname( $path ) )->ID : 0,
		)
	);
	update_post_meta( $id, '_wp_page_template', $template );
	echo ( $page ? 'есть' : 'создана' ), " страница /$path/ #$id\n";
	return $id;
}

/** Форма Contact Form 7. Заведённую форму не трогаем: клиника могла поменять в ней адреса или тексты. */
function oi_form( $name, $title, $form, $mail ) {
	$forms = (array) get_option( 'optika_forms' );
	if ( ! empty( $forms[ $name ] ) && wpcf7_contact_form( $forms[ $name ] ) ) {
		echo "есть форма «{$title}» #{$forms[ $name ]}\n";
		return;
	}
	$sample = wpcf7_contact_form( 21 ); // «Форма записи»: адреса, отправитель и сообщения берём с неё.
	$new    = WPCF7_ContactForm::get_template( array( 'title' => $title ) );
	$new->set_properties(
		array(
			'form'                => $form,
			'mail'                => $mail + $sample->prop( 'mail' ),
			'messages'            => $sample->prop( 'messages' ),
			// Кнопка всегда активна, а про согласие форма напоминает текстом.
			'additional_settings' => 'acceptance_as_validation: on',
		)
	);
	$forms[ $name ] = $new->save();
	update_option( 'optika_forms', array_filter( $forms ) );
	echo "создана форма «{$title}» #{$forms[ $name ]}\n";
}

/** Два поля с одним ключом ACF сохраняет друг поверх друга, поэтому повторов быть не должно. */
function oi_check_keys( $fields, &$seen ) {
	foreach ( $fields as $field ) {
		if ( isset( $seen[ $field['key'] ] ) ) {
			exit( "Повтор ключа {$field['key']}\n" );
		}
		$seen[ $field['key'] ] = 1;
		oi_check_keys( isset( $field['sub_fields'] ) ? $field['sub_fields'] : array(), $seen );
	}
}

function oi_install() {
	$seen = array();
	foreach ( oi_groups() as $group ) {
		oi_check_keys( $group['fields'], $seen );
	}
	foreach ( oi_groups() as $group ) {
		$old = acf_get_field_group( $group['key'] );
		if ( $old && ! empty( $old['ID'] ) ) {
			$group['ID'] = $old['ID'];
		}
		$saved = acf_import_field_group( $group );
		echo "поля: {$group['title']} #{$saved['ID']}\n";
	}

	foreach ( array( 'Круглая', 'Овальная', 'Прямоугольная', 'Панто', 'Кошачий глаз', 'Другая' ) as $shape ) {
		if ( ! term_exists( $shape, 'optika_shape' ) ) {
			wp_insert_term( $shape, 'optika_shape' );
		}
	}

	$main   = oi_page( 'optika', 'Оптика', 'page-optika.php' );
	$frames = oi_page( 'optika/opravy', 'Оправы', 'page-opravy.php' );
	$lenses = oi_page( 'optika/linzy', 'Линзы', 'page-linzy.php' );

	$articles = array();
	foreach ( array( 'kak-chitat-retsept-na-ochki-sph-cyl-ax', 'fotohromnye-ochki-linzy-kotorye-temneyut-na-ulitse', 'chem-otlichayutsya-obychnye-ochki-ot-ochkov-s-perifericheskim-defokusom' ) as $slug ) {
		$article = get_page_by_path( $slug, OBJECT, 'post' );
		if ( $article ) {
			$articles[] = $article->ID;
		} else {
			echo "НЕТ статьи $slug\n";
		}
	}
	$faq = array(
		'Нужен ли рецепт, чтобы заказать очки?' => 'Для оправы рецепт не нужен. Для линз нужен. Если рецепта нет, можем записать на проверку зрения в клинике.',
		'Можно ли заказать линзы без оправы?'   => 'Да. Контактные линзы и линзы для очков можно заказать отдельно. Для линз нужен рецепт. Если его нет, можем записать на проверку зрения.',
		'Можно ли примерить оправу до покупки?' => 'Да. Выберите понравившуюся модель, оставьте заявку, и мы согласуем время примерки в клинике.',
		'Как работает доставка?'                => 'Доставляем заказы по Крыму. При заказе от 10 000 ₽ доставка бесплатная. Стоимость доставки меньшего заказа назовёт менеджер.',
	);
	$rows = array();
	foreach ( $faq as $question => $answer ) {
		$rows[] = array( 'question' => $question, 'answer' => "<p>$answer</p>" );
	}
	foreach (
		array(
			'main_h1'           => 'Оптика в Симферополе',
			'main_sub'          => 'Оправы и линзы для взрослых и детей',
			'main_btn_frames'   => 'Выбрать оправу',
			'main_btn_lenses'   => 'Выбрать линзы',
			'main_for_title'    => 'Выберите оправу',
			'main_frames_title' => 'Оправы в каталоге',
			'main_lenses_title' => 'Линзы в каталоге',
			'main_faq_title'    => 'Частые вопросы',
			'main_faq'          => $rows,
			'main_read_title'   => 'Полезно прочитать',
			'main_read'         => $articles,
		) as $key => $value
	) {
		oi_fill( $key, $value, $main );
	}
	foreach (
		array(
			'opt_sec_frames' => array( 'title' => 'Оправы', 'text' => 'Женские, мужские и детские' ),
			'opt_sec_lenses' => array( 'title' => 'Линзы', 'text' => 'Контактные линзы и линзы для очков' ),
			'opt_for_women'  => array( 'title' => 'Женские' ),
			'opt_for_men'    => array( 'title' => 'Мужские' ),
			'opt_for_unisex' => array( 'title' => 'Унисекс' ),
			'opt_for_kids'   => array( 'title' => 'Детские' ),
		) as $key => $value
	) {
		$now = get_field( $key, $main );
		if ( empty( $now['title'] ) ) {
			update_field( 'field_opt_' . $key, $value, $main );
		}
	}
	oi_fill( 'frames_h1', 'Оправы для очков', $frames );
	oi_fill( 'frames_lead', 'Женские, мужские и детские модели. Оставьте заявку на понравившуюся оправу: примерить её можно в клинике, а линзы подберём по рецепту.', $frames );
	oi_fill( 'lenses_h1', 'Контактные линзы и линзы для очков', $lenses );
	oi_fill( 'lenses_lead', 'Линзы подбираем по рецепту. Если его нет, можем записать на проверку зрения в клинике.', $lenses );
	oi_fill( 'lenses_contact_title', 'Контактные линзы', $lenses );
	oi_fill( 'lenses_glass_title', 'Линзы для очков', $lenses );
	oi_fill( 'lenses_glass_note', 'Окончательная цена зависит от рецепта и выбранной оправы.', $lenses );

	$steps = function ( $list ) {
		$out = array();
		foreach ( $list as $s ) {
			$out[] = array( 'title' => $s[0], 'text' => $s[1], 'icon' => $s[2] );
		}
		return $out;
	};
	foreach (
		array(
			'os_way_frame_title' => 'Как заказать очки',
			'os_way_frame'       => $steps(
				array(
					array( 'Выберите оправу', 'Нажмите «Заказать». Линзы можно добавить в той же заявке.', 'glasses' ),
					array( 'Мы перезвоним', 'Уточним наличие и ответим на вопросы.', 'phone' ),
					array( 'Проверим рецепт', 'Если его нет, можем записать на проверку зрения.', 'recipe' ),
					array( 'Подберём линзы', 'Поможем выбрать линзы по рецепту.', 'lenses' ),
					array( 'Заберите заказ', 'В клинике или оформите доставку по Крыму.', 'bag' ),
				)
			),
			'os_way_lens_title'  => 'Как заказать линзы',
			'os_way_lens'        => $steps(
				array(
					array( 'Выберите линзы', 'Нажмите «Заказать» и оставьте телефон.', 'lenses' ),
					array( 'Мы перезвоним', 'Уточним параметры по рецепту.', 'phone' ),
					array( 'Нет рецепта?', 'Можем записать на проверку зрения и подбор линз.', 'recipe' ),
					array( 'Заберите заказ', 'В клинике или оформите доставку по Крыму.', 'bag' ),
				)
			),
			'os_delivery'        => '<p><strong>От 10 000 ₽ доставка по Крыму бесплатная.</strong> Стоимость доставки меньшего заказа назовёт менеджер.</p>',
			'os_address'         => 'Мичурина, 14 и Белоглинка, Парковая, 2, корп. 3',
			'os_delivery_short'  => 'По Крыму, от 10 000 ₽ бесплатно',
			'os_note_frame'      => 'Цена за оправу. Стоимость линз рассчитаем по рецепту.',
			'os_note_contact'    => 'Цена за упаковку.',
			'os_note_glass'      => 'Окончательная цена зависит от рецепта и оправы.',
			'os_get'             => array( array( 'name' => 'Клиника на Мичурина, 14' ), array( 'name' => 'Клиника в Белоглинке' ) ),
			'os_done'            => '<p><strong>Заявка отправлена.</strong><br />Мы перезвоним в рабочее время: пн–пт с 9:00 до 18:00.</p>',
			'os_fail'            => 'Не удалось отправить заявку. Позвоните нам: +7 (978) 977-03-03',
			'os_help_title'      => "Не знаете,\nчто выбрать?",
			'os_help_1'          => 'Оставьте имя и телефон',
			'os_help_2'          => 'Мы перезвоним и поможем с выбором. Если нужно, можем записать на проверку зрения',
			'os_help_btn'        => 'Перезвоните мне',
		) as $key => $value
	) {
		oi_fill( $key, $value, 'option' );
	}

	/* Формы. Согласие и строку про отзыв берём слово в слово из действующей формы сайта. */
	$sample = wpcf7_contact_form( 21 )->prop( 'form' );
	if ( ! preg_match( '~\[acceptance.*\[/acceptance\]~s', $sample, $accept ) || ! preg_match( '~<div style="text-align:left[^>]*>(.*?)</div>~s', $sample, $recall ) ) {
		exit( "В форме 21 не нашёлся текст согласия\n" );
	}
	// Документы открываем в новой вкладке, чтобы посетитель не потерял набранный заказ.
	$accept[0] = str_replace( '<a href="/', '<a target="_blank" href="/', $accept[0] );
	$person = '<div style="display:none">[text your-ip class:input-form placeholder "IP"]</div>' . "\n"
		. '<div class="item-form">[text* your-name class:input-form autocomplete:name placeholder "Ваше имя"]</div>' . "\n"
		. '<div class="item-form">[tel* your-tel class:input-phone class:input-form autocomplete:tel placeholder "+7 (___) ___-__-__"]</div>' . "\n";
	$agree  = "\n" . '<div class="checkbox">' . $accept[0] . '</div>' . "\n" . '<div class="opt-recall">' . trim( $recall[1] ) . '</div>';
	$hidden = '';
	foreach ( array( 'number', 'item', 'article', 'price', 'color', 'set', 'add', 'recipe', 'get', 'url', 'page' ) as $name ) {
		$hidden .= "[hidden order-$name]\n";
	}
	$tail = "\nIP клиента: [your-ip]\nСогласие на обработку персональных данных: [accept]\n-- \nЗаявка с сайта [_site_title] [_site_url]";
	oi_form(
		'order',
		'Оптика: заказ',
		$hidden . "[optika_order]\n" . '<div class="item-form opt-city" hidden>[text order-city class:input-form placeholder "Город или посёлок"]</div>' . "\n"
			. $person . '<div class="btn-main">[submit "Заказать"]</div>' . $agree,
		array(
			'subject' => 'Заявка на оптику: [order-item]',
			'body'    => "Номер заявки: [order-number]\nТовар: [order-item]\nАртикул: [order-article]\nЦена на сайте: [order-price]\nЦвет оправы: [order-color]\nСостав заказа: [order-set]\nДобавить к заказу: [order-add]\nРецепт на линзы: [order-recipe]\nКак получить: [order-get]\nГород или посёлок: [order-city]\n\nИмя: [your-name]\nТелефон: [your-tel]\n\nКарточка товара: [order-url]\nСтраница: [order-page]$tail",
		)
	);
	oi_form(
		'help',
		'Оптика: помочь с выбором',
		"[hidden order-number]\n[hidden order-page]\n" . $person . '<div class="btn-main">[submit "Перезвоните мне"]</div>' . $agree,
		array(
			'subject' => 'Оптика: помочь с выбором',
			'body'    => "Номер заявки: [order-number]\nИмя: [your-name]\nТелефон: [your-tel]\n\nСтраница: [order-page]$tail",
		)
	);

	/* SEO */
	$seo = array(
		$main   => array( 'Оптика в Симферополе: оправы, очки и линзы | Инвизер', 'Женские, мужские и детские оправы, контактные линзы и линзы для очков в клинике «Инвизер» в Симферополе. Примерка в клинике, доставка по Крыму от 10 000 ₽ бесплатно.' ),
		$frames => array( 'Оправы для очков в Симферополе: женские, мужские, детские | Инвизер', 'Оправы для очков в Симферополе: женские, мужские и детские модели, цены и размеры. Примерка в клинике «Инвизер», доставка по Крыму.' ),
		$lenses => array( 'Контактные линзы и линзы для очков в Симферополе | Инвизер', 'Контактные линзы и линзы для очков в Симферополе: виды и цены. Подбор по рецепту в клинике «Инвизер», доставка по Крыму.' ),
	);
	foreach ( $seo as $id => $meta ) {
		foreach ( array( 'title', 'metadesc' ) as $i => $name ) {
			if ( ! get_post_meta( $id, '_yoast_wpseo_' . $name, true ) ) {
				WPSEO_Meta::set_value( $name, $meta[ $i ], $id );
			}
		}
	}
	WPSEO_Options::set( 'title-optika_frame', 'Оправа %%title%%, цена в Симферополе | Инвизер' );
	WPSEO_Options::set( 'metadesc-optika_frame', 'Оправа %%title%%: размер %%optika_size%%, цвета, цена. Примерка в клинике «Инвизер» в Симферополе, доставка по Крыму.' );
	WPSEO_Options::set( 'title-optika_lens', '%%title%%, цена в Симферополе | Инвизер' );
	WPSEO_Options::set( 'metadesc-optika_lens', '%%title%%: характеристики и цена. Подбор по рецепту в клинике «Инвизер» в Симферополе, доставка по Крыму.' );

	/* Поиск по сайту */
	$asl = get_option( 'asl_options' );
	if ( is_array( $asl ) && isset( $asl['customtypes'] ) && is_array( $asl['customtypes'] ) ) {
		$asl['customtypes'] = array_values( array_unique( array_merge( $asl['customtypes'], array( 'optika_frame', 'optika_lens' ) ) ) );
		update_option( 'asl_options', $asl );
		echo 'поиск: ' . implode( ', ', $asl['customtypes'] ) . "\n";
	} else {
		echo "НЕТ настроек Ajax Search Lite в ожидаемом виде\n";
	}
	flush_rewrite_rules();
}

/* ---------- Переходы на раздел ---------- */

/** Пункт меню сразу после пункта $after (и его подпунктов); уже есть такой — ничего не делаем. */
function oi_menu_item( $menu, $after, $item, $parent = 0 ) {
	$items = wp_get_nav_menu_items( $menu );
	foreach ( $items as $have ) {
		if ( $have->title === $item['menu-item-title'] && (int) $have->menu_item_parent === (int) $parent ) {
			echo "есть пункт «{$have->title}» в «{$menu}»\n";
			return $have->ID;
		}
	}
	$position = 0;
	$inside   = array();
	foreach ( $items as $have ) {
		if ( $have->ID === $after || in_array( (int) $have->menu_item_parent, $inside, true ) ) {
			$inside[] = $have->ID;
			$position = max( $position, $have->menu_order );
		}
	}
	if ( ! $position ) {
		exit( "Не найден пункт #$after в «{$menu}»\n" );
	}
	global $wpdb;
	foreach ( $items as $have ) {
		if ( $have->menu_order > $position ) {
			$wpdb->update( $wpdb->posts, array( 'menu_order' => $have->menu_order + 1 ), array( 'ID' => $have->ID ) );
			clean_post_cache( $have->ID );
		}
	}
	$id = wp_update_nav_menu_item(
		wp_get_nav_menu_object( $menu )->term_id,
		0,
		$item + array( 'menu-item-status' => 'publish', 'menu-item-position' => $position + 1, 'menu-item-parent-id' => $parent )
	);
	echo "добавлен пункт «{$item['menu-item-title']}» в «{$menu}» #$id\n";
	return $id;
}

function oi_menu_find( $menu, $title ) {
	foreach ( wp_get_nav_menu_items( $menu ) as $item ) {
		if ( $item->title === $title ) {
			return $item->ID;
		}
	}
	exit( "В «{$menu}» нет пункта «{$title}»\n" );
}

function oi_target( $title, $path, $type = 'page' ) {
	return array(
		'menu-item-title'     => $title,
		'menu-item-type'      => 'post_type',
		'menu-item-object'    => $type,
		'menu-item-object-id' => get_page_by_path( $path, OBJECT, $type )->ID,
	);
}

function oi_links() {
	// 1–5. Главное меню, компьютер и телефон: выводится одно и то же меню.
	$menu = 'Главное меню';
	$top  = oi_menu_item( $menu, oi_menu_find( $menu, 'Наши услуги' ), oi_target( 'Оптика', 'optika' ) + array( 'menu-item-classes' => 'menu-item_optika' ) );
	$one  = oi_menu_item( $menu, $top, oi_target( 'Оправы', 'optika/opravy' ), $top );
	$two  = oi_menu_item( $menu, $one, oi_target( 'Линзы', 'optika/linzy' ), $top );
	oi_menu_item( $menu, $two, oi_target( 'Подбор очков', 'optika', 'service' ), $top );

	// 6. Подвал.
	oi_menu_item( 'Услуги', oi_menu_find( 'Услуги', 'Подбор оптики' ), oi_target( 'Каталог оптики', 'optika' ) );

	// 7. Баннер на главной.
	$front = (int) get_option( 'page_on_front' );
	$found = false;
	foreach ( (array) get_field( 'баннер', $front ) as $i => $slide ) {
		if ( false !== mb_stripos( wp_json_encode( $slide, JSON_UNESCAPED_UNICODE ), 'Собственная оптика' ) ) {
			update_post_meta( $front, "баннер_{$i}_кнопка_текст_кнопки", 'Перейти в каталог' );
			update_post_meta( $front, "баннер_{$i}_кнопка_ссылка_кнопки", '/optika/' );
			update_post_meta( $front, "баннер_{$i}_кнопка_модалка", '' );
			clean_post_cache( $front );
			$found = true;
			echo "баннер: слайд $i\n";
		}
	}
	echo $found ? '' : "НЕ найден слайд «Собственная оптика»\n";

	// 8–10 — в шаблонах single-service.php и category.php. 11. Статья про оправы Nano.
	$post = get_page_by_path( 'detskie-opravy-nano-innovatsii-bezopasnost-i-komfort', OBJECT, 'post' );
	if ( ! $post ) {
		echo "НЕТ статьи про оправы Nano\n";
	} elseif ( false === strpos( $post->post_content, '/optika/opravy/#brand=nano' ) ) {
		$button = "\n\n" . '<p><a class="btn-main" href="/optika/opravy/#brand=nano">Смотреть оправы Nano</a></p>';
		wp_update_post( wp_slash( array( 'ID' => $post->ID, 'post_content' => rtrim( $post->post_content ) . $button ) ) );
		echo "статья #{$post->ID}: кнопка добавлена\n";
	} else {
		echo "статья #{$post->ID}: кнопка уже есть\n";
	}
}

if ( 'export' === $optika_mode ) {
	$optika_export = array();
	foreach ( oi_groups() as $optika_group ) {
		$optika_saved           = acf_get_field_group( $optika_group['key'] );
		$optika_saved['fields'] = acf_get_fields( $optika_saved );
		$optika_export[]        = acf_prepare_field_group_for_export( $optika_saved );
	}
	echo acf_json_encode( $optika_export );
} elseif ( 'links' === $optika_mode ) {
	oi_links();
} else {
	oi_install();
}
echo "\n";
