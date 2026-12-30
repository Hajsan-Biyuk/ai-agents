<?php
/**
 * Слайд «График работы в январе» на главной invizer.ru. Повторный запуск дублей не создаёт.
 *
 * wp eval-file install.php backup         — вывести нынешние слайды (JSON), ничего не меняя
 * wp eval-file install.php add картинка   — поле «Показывать по», картинка, слайд первым
 * wp eval-file install.php until 20270110 — поменять дату у слайда с графиком
 * wp eval-file install.php remove         — убрать слайд с графиком (откат)
 */

const REPEATER = 'field_677f8a3e67f88';
const TITLE = 'field_677f8a5c67f89';
const TEXT = 'field_677f8a6967f8a';
const BACK = 'field_677f8a7367f8b';
const PHOTO = 'field_677f8a7b67f8c';
const BUTTON = 'field_677f8a8867f8d';
const UNTIL = 'field_677f8ab567f91';
const SLIDE_TITLE = '<span>График работы <br>клиники в январе</span>';

[$cmd, $arg] = array_pad($args, 2, '');
$pid = (int) get_option('page_on_front');
$rows = get_field(REPEATER, $pid, false);
if (!is_array($rows) || !$rows) {
    WP_CLI::error('Слайды не прочитались, ничего не меняю.');
}
$others = array_values(array_filter($rows, fn($r) => $r[TITLE] !== SLIDE_TITLE));
$mine = array_values(array_filter($rows, fn($r) => $r[TITLE] === SLIDE_TITLE));

if ($cmd === 'backup') {
    echo wp_json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), "\n";
    return;
}

if ($cmd === 'add') {
    if (!acf_get_field(UNTIL)) {
        acf_update_field([
            'key' => UNTIL,
            'label' => 'Показывать по',
            'name' => 'показывать_по',
            'type' => 'date_picker',
            'instructions' => 'Последний день показа слайда. Пусто — показывать всегда.',
            'display_format' => 'd.m.Y',
            'return_format' => 'Y-m-d',
            'first_day' => 1,
            'parent' => acf_get_field(REPEATER)['ID'],
            'menu_order' => 5,
        ]);
        WP_CLI::log('Поле «Показывать по» добавлено.');
    }
    $img = $mine ? (int) $mine[0][BACK] : 0;
    if (!$img) {
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        $img = media_handle_sideload(
            ['name' => 'grafik-yanvar-2027.jpg', 'tmp_name' => $arg],
            0,
            'График работы в январе 2027',
        );
        if (is_wp_error($img)) {
            WP_CLI::error($img->get_error_message());
        }
    }
    $new = [
        [
            TITLE => SLIDE_TITLE,
            TEXT => '1–3 января: выходные<br><b>4–5 января: с 9:00 до 16:00</b><br>6–10 января: выходные<br>С 11 января: работаем в обычном режиме',
            BACK => $img,
            PHOTO => '',
            BUTTON => [
                'field_677f8a9367f8e' => 'Записаться на приём',
                'field_677f8a9a67f8f' => '#callback',
                'field_677f8aa267f90' => 1,
            ],
            UNTIL => '20270110',
        ],
        ...$others,
    ];
} elseif ($cmd === 'until' && $mine && preg_match('/^\d{8}$/', $arg)) {
    $new = $rows;
    foreach ($new as &$r) {
        if ($r[TITLE] === SLIDE_TITLE) {
            $r[UNTIL] = $arg;
        }
    }
    unset($r);
} elseif ($cmd === 'remove') {
    $new = $others;
} else {
    WP_CLI::error('backup | add картинка | until ГГГГММДД | remove');
}

update_field(REPEATER, $new, $pid);

// Старые слайды должны остаться слово в слово (новое пустое поле даты не считается).
$norm = fn($list) => array_map(function ($r) {
    unset($r[UNTIL]);
    array_walk_recursive($r, fn(&$v) => ($v = (string) $v));
    return $r;
}, $list);
$after = array_values(array_filter(get_field(REPEATER, $pid, false), fn($r) => $r[TITLE] !== SLIDE_TITLE));
if ($norm($after) !== $norm($others)) {
    WP_CLI::error('Прежние слайды изменились — вернуть из backup!');
}
WP_CLI::success(
    sprintf('%s: слайдов %d, прежние не изменились.', $cmd, count(get_field(REPEATER, $pid, false))),
);
