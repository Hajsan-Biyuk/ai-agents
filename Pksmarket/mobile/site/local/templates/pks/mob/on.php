<?php
/**
 * Мобильная версия по макету Figma (12.2026). Флаг и общие помощники; подключается первой строкой header.php.
 * Скрытый просмотр: ?pks_m=1 включает себе, ?pks_m=0 выключает (cookie на всех городах).
 * Включить всем: COption::SetOptionString('main', 'pks_mob', 'Y'); выключить: 'N'.
 * Флаг выключен — страницы те же, что были. Вёрстка действует при ширине до 767 px, шире — только калькулятор в карточке товара.
 */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

if (!function_exists('pksMob')) {
	function pksMob(): bool {
		static $on = null;
		if ($on !== null) return $on;
		$get = $_GET['pks_m'] ?? null;
		if ($get === '1' || $get === '0') {
			$opt = ['expires' => time() + 60 * 86400, 'path' => '/', 'samesite' => 'Lax'];
			if (preg_match('/(^|\.)pksmarket\.ru$/', strtolower((string)($_SERVER['HTTP_HOST'] ?? '')))) $opt['domain'] = 'pksmarket.ru';
			if (!headers_sent()) setcookie('pks_m', $get, $opt);
			return $on = $get === '1';
		}
		$cookie = $_COOKIE['pks_m'] ?? '';
		if ($cookie === '1' || $cookie === '0') return $on = $cookie === '1';
		return $on = COption::GetOptionString('main', 'pks_mob', 'N') === 'Y';
	}

	/** Иконка: маска из mob.css, цвет — от текста. */
	function pksMobIcon(string $name): string {
		return '<i class="m-i m-i--' . $name . '" aria-hidden="true"></i>';
	}

	/** «/ шт.», «/ уп.» — $own: свойство товара V2_UNIT, «—» значит «единица не подтверждена, не писать». */
	function pksMobUnit($measure, $own = ''): string {
		$own = trim((string)$own);
		if ($own === '—') return '';
		$u = $own !== '' ? $own : trim((string)$measure);
		$map = ['' => 'шт.', 'шт' => 'шт.', 'упа' => 'уп.', 'упаковка' => 'уп.', 'уп' => 'уп.', 'лис' => 'лист', 'рул' => 'рулон', 'меш' => 'мешок', 'пог' => 'п. м', 'м2' => 'м²', 'м3' => 'м³'];
		return $map[$u] ?? $u;
	}

	function pksMobMoney($n): string {
		$n = (float)$n;
		return number_format($n, abs($n - round($n)) < 0.005 ? 0 : 2, ',', "\u{00A0}") . "\u{00A0}₽";
	}

	/** Вес в граммах → «28,43 кг», «1,42 т». Нет веса — пустая строка. */
	function pksMobWeight($g): string {
		$g = (float)$g;
		if ($g <= 0) return '';
		if ($g < 1000) return round($g) . "\u{00A0}г";
		$ton = $g >= 1000000;
		$s = number_format($g / ($ton ? 1000000 : 1000), 2, ',', "\u{00A0}");
		return rtrim(rtrim($s, '0'), ',') . "\u{00A0}" . ($ton ? 'т' : 'кг');
	}

	/** Кнопка «В корзину»; степпер вместо неё рисует mob.js, когда товар в корзине. */
	function pksMobBuy(int $id): string {
		return '<div class="m-buy m-only" data-m-buy="' . $id . '"><button type="button" class="m-btn m-btn--red">' . pksMobIcon('cart') . 'В корзину</button></div>';
	}

	/** Корзина для скриптов: ['q' => [ID товара => количество], 'n' => позиций]. */
	function pksMobCart(): array {
		if (!\Bitrix\Main\Loader::includeModule('sale')) return ['q' => [], 'n' => 0];
		$q = [];
		foreach (\Bitrix\Sale\Basket::loadItemsForFUser(\Bitrix\Sale\Fuser::getId(), SITE_ID) as $item) {
			if (!$item->isDelay()) $q[$item->getProductId()] = ($q[$item->getProductId()] ?? 0) + (float)$item->getQuantity();
		}
		return ['q' => $q, 'n' => count($q)];
	}

	function pksMobCityIn(): string {
		$code = function_exists('getCurrentCity') ? (string)getCurrentCity() : '';
		return ['simferopol' => 'Симферополе', 'mariupol' => 'Мариуполе'][$code] ?? 'Краснодаре';
	}

	/** Серый блок «Нужна помощь?» — открывает шторку «Связаться». */
	function pksMobHelp(string $title): string {
		return '<button type="button" class="m-help m-only" data-m-sheet="m-contact"><span class="m-help__ic">' . pksMobIcon('phone')
			. '</span><span class="m-help__t"><b>' . htmlspecialcharsbx($title) . '</b>Связаться с менеджером</span>' . pksMobIcon('arrow') . '</button>';
	}

	/** Площадь одного листа, м²; 0 — калькулятор не показывать. */
	function pksMobArea(array $r): float {
		if (empty($r['V2'])) {
			$r = (static function (array $arResult): array {
				include TMPL_PATH . '/components/bitrix/catalog.element/bootstrap_v4/v2_data.php';
				return $arResult;
			})($r);
		}
		if (!empty($r['V2']['per_m2'])) return 0.0;
		$area = (float)($r['V2']['area'] ?? 0);
		$explicit = (float)str_replace(',', '.', (string)($r['PROPERTIES']['V2_UNIT_AREA']['VALUE'] ?? '')) > 0;
		if ($area <= 0 || $explicit) return $area;
		$sheets = [1428, 1429, 1430, 1432, 1433, 1434, 1435, 1436]; // гипсокартон, древесно-плитные. Шифер (1475) — внахлёст: считать только по V2_UNIT_AREA (полезная площадь)
		if (!in_array((int)($r['IBLOCK_SECTION_ID'] ?? 0), $sheets, true)) return 0.0;
		// Длина × ширина надёжнее «Покрытия»: у OSB 1250×2800 там 3,125 вместо 3,5
		$mm = static function (string $code) use ($r): int {
			return preg_match('/^\s*(\d[\d\s]*)мм/u', (string)($r['PROPERTIES'][$code]['VALUE'] ?? ''), $m) ? (int)preg_replace('/\D/', '', $m[1]) : 0;
		};
		return $mm('PROP_4') * $mm('PROP_6') / 1e6 ?: $area;
	}
}
