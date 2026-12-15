<?php
/**
 * Источник заявки и адрес страницы — перенос 1:1 из telegram-zayavki 1.2.3
 * (includes/class-source.php, TZ_Messages::page_url/idn_label). Правило tg-zayavki-istochnik.md.
 */

class TZ_Messages {
	/**
	 * Адрес страницы для сообщения: без ?query и #, домен и путь кириллицей.
	 *
	 * @param string $url Адрес.
	 */
	public static function page_url($url) {
		$url = (string) preg_replace('/[?#].*$/', '', (string) $url);
		if (!preg_match('~^(https?://)([^/:]+)(.*)$~i', $url, $m)) {
			return $url;
		}
		$host = implode('.', array_map(array(__CLASS__, 'idn_label'), explode('.', strtolower($m[2]))));
		$path = rawurldecode($m[3]);
		// Битый %-код в пути даёт не-UTF-8 — тогда оставляем путь как был.
		if (!preg_match('//u', $path)) {
			$path = $m[3];
		}
		return $m[1] . $host . $path;
	}

	/**
	 * Метка домена xn--… в Unicode (RFC 3492). Ошибка — метка без изменений.
	 *
	 * @param string $label Метка домена.
	 */
	public static function idn_label($label) {
		if (strpos($label, 'xn--') !== 0) {
			return $label;
		}
		if (function_exists('idn_to_utf8')) {
			$utf = idn_to_utf8($label, 0, defined('INTL_IDNA_VARIANT_UTS46') ? INTL_IDNA_VARIANT_UTS46 : 0);
			if (is_string($utf) && $utf !== '') {
				return $utf;
			}
		}
		if (!function_exists('mb_chr')) {
			return $label;
		}

		$input = substr($label, 4);
		$delim = strrpos($input, '-');
		$out = $delim === false ? array() : str_split(substr($input, 0, $delim));
		$pos = $delim === false ? 0 : $delim + 1;
		$len = strlen($input);
		$n = 128;
		$i = 0;
		$bias = 72;
		while ($pos < $len) {
			$old = $i;
			$w = 1;
			for ($k = 36; ; $k += 36) {
				if ($pos >= $len) {
					return $label;
				}
				$c = ord($input[$pos++]);
				if ($c >= 48 && $c <= 57) {
					$digit = $c - 22;
				} elseif ($c >= 97 && $c <= 122) {
					$digit = $c - 97;
				} else {
					return $label;
				}
				$i += $digit * $w;
				$t = $k <= $bias ? 1 : ($k >= $bias + 26 ? 26 : $k - $bias);
				if ($digit < $t) {
					break;
				}
				$w *= 36 - $t;
			}
			$count = count($out) + 1;
			$delta = $old === 0 ? intdiv($i - $old, 700) : intdiv($i - $old, 2);
			$delta += intdiv($delta, $count);
			for ($bias = 0; $delta > 455; $bias += 36) {
				$delta = intdiv($delta, 35);
			}
			$bias += intdiv(36 * $delta, $delta + 38);
			$n += intdiv($i, $count);
			$i %= $count;
			if ($n > 0x10FFFF) {
				return $label;
			}
			array_splice($out, $i, 0, array(mb_chr($n, 'UTF-8')));
			$i++;
		}
		return implode('', $out);
	}
}

class TZ_Source {
	const FIRST = 'tz_src';
	const VISIT = 'tz_src_s';


	/**
	 * Строка для Telegram из cookie текущего запроса.
	 * Группа обычно общая с заказчиком, поэтому источник зашифрован: ДДЧЧММ-XY,
	 * X — этот визит, Y — первый заход. Легенда — правило студии tg-zayavki-istochnik.md.
	 *
	 * @return array<int, string>
	 */
	public static function lines() {
		$first = self::cookie(self::FIRST);
		$visit = self::cookie(self::VISIT);
		if ($visit === null) {
			$visit = $first;
		}
		if ($first === null) {
			$first = $visit;
		}
		return array('<b>Номер заявки:</b> ' . date('dHi') . '-' . self::code($visit) . self::code($first));
	}

	/**
	 * Цифра источника: 1 поиск Яндекс, 2 другой поиск, 3 реклама, 4 карты, 5 соцсеть,
	 * 6 ссылка, 7 метка, 8 прямой, 0 не определён.
	 *
	 * @param array{r: string, l: string}|null $touch Касание.
	 */
	public static function code($touch) {
		if ($touch === null) {
			return 0;
		}
		$text = self::describe($touch);
		foreach (array('Поиск (SEO) — Яндекс' => 1, 'Поиск (SEO)' => 2, 'Реклама' => 3, 'Карты' => 4, 'Соцсеть' => 5, 'Переход' => 6, 'Метка' => 7, 'Прямой' => 8) as $prefix => $code) {
			if (strpos($text, $prefix) === 0) {
				return $code;
			}
		}
		return 0;
	}

	/**
	 * Человеческое описание касания.
	 *
	 * @param array{r: string, l: string} $touch Реферер и страница входа.
	 */
	public static function describe($touch) {
		$query = array();
		parse_str((string) parse_url($touch['l'], PHP_URL_QUERY), $query);
		$get = static function ($key) use ($query) {
			return isset($query[$key]) && is_string($query[$key]) ? trim($query[$key]) : '';
		};

		$src = $get('utm_source');
		$medium = strtolower($get('utm_medium'));
		$campaign = $get('utm_campaign') !== '' ? ', кампания: ' . $get('utm_campaign') : '';

		if ($get('yclid') !== '' || $get('gclid') !== '' || in_array($medium, array('cpc', 'ppc', 'cpm', 'cpa', 'paid', 'ads', 'retargeting'), true)) {
			if ($src === '') {
				$src = $get('yclid') !== '' ? 'Яндекс Директ' : ($get('gclid') !== '' ? 'Google Ads' : '');
			}
			return 'Реклама' . ($src !== '' ? ' — ' . $src : '') . $campaign;
		}
		if ($src !== '') {
			return 'Метка: ' . $src . ($medium !== '' ? ' / ' . $medium : '') . $campaign;
		}

		$host = preg_replace('/^www\./', '', strtolower((string) parse_url($touch['r'], PHP_URL_HOST)));
		if ($host === '') {
			// ysclid Яндекс дописывает к переходам из поиска и своих сервисов, даже когда реферер срезан.
			return $get('ysclid') !== '' ? 'Поиск (SEO) — Яндекс' : 'Прямой заход (адрес, закладка или мессенджер без ссылки)';
		}

		$social = array('vk.com', 'vk.ru', 'ok.ru', 't.me', 'telegram.org', 'max.ru', 'wa.me', 'whatsapp.com', 'dzen.ru', 'zen.yandex.ru', 'youtube.com', 'instagram.com', 'facebook.com', 'tiktok.com', 'pinterest.com');
		foreach ($social as $domain) {
			if (self::is_host($host, $domain)) {
				return 'Соцсеть / мессенджер — ' . $host;
			}
		}

		$engines = array(
			'yandex' => 'Яндекс',
			'ya' => 'Яндекс',
			'google' => 'Google',
			'bing' => 'Bing',
			'mail' => 'Mail.ru',
			'rambler' => 'Рамблер',
			'duckduckgo' => 'DuckDuckGo',
			'yahoo' => 'Yahoo',
		);
		foreach ($engines as $brand => $name) {
			// yandex.ru, yandex.com.tr, google.co.uk; mail.ru — только go.mail.ru.
			if ($brand === 'mail' ? self::is_host($host, 'go.mail.ru') : preg_match('/(^|\.)' . $brand . '\.[a-z]{2,3}(\.[a-z]{2})?$/', $host)) {
				$path = (string) parse_url($touch['r'], PHP_URL_PATH);
				if (strpos($path, '/maps') === 0 || strpos($host, 'maps.') === 0) {
					return 'Карты — ' . $name . ' Карты';
				}
				return 'Поиск (SEO) — ' . $name;
			}
		}

		return 'Переход по ссылке — ' . $host;
	}

	/**
	 * @param string $name Имя cookie.
	 * @return array{r: string, l: string}|null
	 */
	private static function cookie($name) {
		if (empty($_COOKIE[$name]) || !is_string($_COOKIE[$name])) {
			return null;
		}
		$data = json_decode(($_COOKIE[$name]), true);
		if (!is_array($data)) {
			return null;
		}
		// Cookie приходят от клиента: только строки, с ограничением длины.
		return array(
			'r' => isset($data['r']) && is_string($data['r']) ? substr($data['r'], 0, 300) : '',
			'l' => isset($data['l']) && is_string($data['l']) ? substr($data['l'], 0, 500) : '',
		);
	}

	private static function is_host($host, $domain) {
		return $host === $domain || substr($host, -strlen('.' . $domain)) === '.' . $domain;
	}
}
