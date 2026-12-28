<?php
// Самопроверка логики раздела без WordPress: php Инвизер/optika/tests/catalog-test.php
define( 'ABSPATH', __DIR__ );
function add_action() {}
function add_filter() {}
function wp_parse_url( $url, $part ) {
	return parse_url( $url, $part );
}
function wp_unslash( $v ) {
	return $v;
}
function wp_date( $f ) {
	return date( $f );
}
require __DIR__ . '/../theme/inc/optika/catalog.php';
require __DIR__ . '/../theme/inc/optika/source.php';

$fail = 0;
function same( $want, $got, $what ) {
	global $fail;
	if ( $want !== $got ) {
		++$fail;
		echo "ОШИБКА $what: ждали " . var_export( $want, true ) . ', получили ' . var_export( $got, true ) . "\n";
	}
}

foreach ( array(
	array( array(), '' ),
	array( array( '0-3' ), '0–3 года' ),
	array( array( '4-7' ), '4–7 лет' ),
	array( array( '0-3', '4-7' ), '0–7 лет' ),
	array( array( '8-12', '13' ), 'от 8 лет' ),
	array( array( '13' ), 'от 13 лет' ),
	array( array( '0-3', '8-12' ), '0–3 года, 8–12 лет' ),
	array( array( '0-3', '4-7', '8-12', '13' ), 'любой возраст' ),
) as $case ) {
	same( $case[1], optika_age_label( $case[0] ), 'возраст ' . implode( '+', $case[0] ) );
}
foreach ( array( 45 => 's', 49 => 's', 50 => 'm', 53 => 'm', 54 => 'l' ) as $width => $size ) {
	same( $size, optika_size_key( $width ), "размер $width" );
}
foreach ( array( 1 => '1 штука', 3 => '3 штуки', 11 => '11 штук', 30 => '30 штук', 92 => '92 штуки' ) as $n => $text ) {
	same( $text, optika_pieces( $n ), "штуки $n" );
}
same( "от 2\u{a0}500\u{a0}₽", optika_price( 2500, true ), 'цена' );

$item  = fn( $id, $a, $b ) => array( 'id' => $id, 'a' => $a, 'b' => $b );
$items = array( $item( 1, 0, 0 ), $item( 2, 0, 1 ), $item( 3, 1, 1 ), $item( 4, 0, 0 ), $item( 5, 0, 0 ), $item( 6, 0, 0 ) );
$rules = array( fn( $i ) => $i['a'], fn( $i ) => $i['b'], fn() => true );
same( array( 3, 2, 1, 4 ), array_column( optika_pick( $items, $rules ), 'id' ), 'подбор 4 товаров' );

$cookie = function ( $r, $l ) {
	return json_encode( array( 'r' => $r, 'l' => $l ) );
};
foreach ( array(
	array( '', '', '00' ),
	array( $cookie( '', 'https://invizer.ru/' ), $cookie( 'https://yandex.ru/', 'https://invizer.ru/' ), '81' ),
	array( $cookie( '', 'https://invizer.ru/?yclid=1' ), '', '33' ),
	array( $cookie( 'https://www.google.com/', 'https://invizer.ru/' ), $cookie( 'https://vk.com/x', 'https://invizer.ru/' ), '25' ),
) as $case ) {
	$_COOKIE = array_filter( array( 'tz_src_s' => $case[0], 'tz_src' => $case[1] ) );
	same( $case[2], substr( Optika_Source::number(), -2 ), 'источник' );
}
same( 'https://invizer.ru/optika/', Optika_Source::page_url( 'https://invizer.ru/optika/?ysclid=1#x' ), 'адрес страницы' );

echo $fail ? "Ошибок: $fail\n" : "Все проверки прошли\n";
exit( $fail ? 1 : 0 );
