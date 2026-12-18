<?php
// Редизайн 2026 под флагом: ?sk_preview=1 — включить себе, ?sk_preview=0 — выключить. Для всех — SK_DEFAULT_ON = true.
if (!defined('SK_NEW')) {
	define('SK_DEFAULT_ON', true); // 18.11.2026 включено для всех по команде заказчика; откат — false
	define('SK_V', '13');
	if (isset($_GET['sk_preview']) && ($_GET['sk_preview'] === '1' || $_GET['sk_preview'] === '0')) {
		setcookie('sk_preview', $_GET['sk_preview'], time() + 86400 * 30, '/');
		$_COOKIE['sk_preview'] = $_GET['sk_preview'];
	}
	$skCookie = isset($_COOKIE['sk_preview']) ? (string)$_COOKIE['sk_preview'] : '';
	define('SK_NEW', SK_DEFAULT_ON ? $skCookie !== '0' : $skCookie === '1');
	define('SK_PATH', '/bitrix/templates/shop/sk');
	define('SK_INN', '2636805780'); // ИНН оператора ООО «СТРОЙ КРОВЛЯ» (от заказчика 18.11.2026)
}

function sk_menu($type, $class, $mod = '')
{
	$GLOBALS['APPLICATION']->IncludeComponent('bitrix:menu', 'sk_list', array(
		'ROOT_MENU_TYPE' => $type, 'MAX_LEVEL' => '1', 'CHILD_MENU_TYPE' => '', 'USE_EXT' => 'Y',
		'MENU_CACHE_TYPE' => 'A', 'MENU_CACHE_TIME' => '86400', 'MENU_CACHE_USE_GROUPS' => 'N', 'MENU_CACHE_GET_VARS' => array(),
		'DELAY' => 'N', 'ALLOW_MULTI_SELECT' => 'N', 'SK_CLASS' => $class, 'SK_LIST_MOD' => $mod,
	), false, array('HIDE_ICONS' => 'Y'));
}

/**
 * Поля новой главной из инфоблока «Главная страница» (код home-page, один элемент).
 * Кеш сбрасывается сам при сохранении элемента (тег iblock_id_N). Пустое поле — значение по умолчанию из шаблона.
 */
function sk_home_props()
{
	static $data = null;
	if ($data !== null) return $data;
	$data = array('ID' => 0, 'IBLOCK_ID' => 0, 'P' => array());
	$cache = new CPHPCache();
	if ($cache->InitCache(86400, 'sk_home_' . SITE_ID, '/sk_home')) {
		$data = $cache->GetVars();
	} elseif (CModule::IncludeModule('iblock') && $cache->StartDataCache()) {
		$GLOBALS['CACHE_MANAGER']->StartTagCache('/sk_home');
		$ib = CIBlock::GetList(array(), array('CODE' => 'home-page', 'TYPE' => 'info', 'SITE_ID' => SITE_ID))->Fetch();
		if ($ib) {
			$GLOBALS['CACHE_MANAGER']->RegisterTag('iblock_id_' . $ib['ID']);
			$ob = CIBlockElement::GetList(array('SORT' => 'ASC', 'ID' => 'ASC'), array('IBLOCK_ID' => $ib['ID'], 'ACTIVE' => 'Y'), false, array('nTopCount' => 1))->GetNextElement();
			if ($ob) {
				$f = $ob->GetFields();
				$data = array('ID' => (int)$f['ID'], 'IBLOCK_ID' => (int)$ib['ID'], 'P' => $ob->GetProperties());
			}
		}
		$GLOBALS['CACHE_MANAGER']->EndTagCache();
		$cache->EndDataCache($data);
	}
	return $data;
}

// Текст поля, готовый к выводу: строки экранированы, HTML-поля (визуальный редактор) — как есть от администратора.
function sk_home($code, $default = '')
{
	$d = sk_home_props();
	if (empty($d['P'][$code])) return $default;
	$p = $d['P'][$code];
	if ($p['USER_TYPE'] === 'HTML') {
		$t = isset($p['~VALUE']['TEXT']) ? trim($p['~VALUE']['TEXT']) : '';
	} elseif ($p['PROPERTY_TYPE'] === 'F') {
		$t = $p['VALUE'] ? (string)CFile::GetPath($p['VALUE']) : '';
	} else {
		$t = is_array($p['VALUE']) ? '' : trim((string)$p['VALUE']);
	}
	return $t !== '' ? $t : $default;
}

// Множественное поле: массив array('text' => ..., 'desc' => ...), экранировано.
function sk_home_list($code)
{
	$d = sk_home_props();
	$out = array();
	if (!empty($d['P'][$code]['VALUE']) && is_array($d['P'][$code]['VALUE'])) {
		foreach ($d['P'][$code]['VALUE'] as $i => $v) {
			if (trim($v) === '') continue;
			$out[] = array('text' => $v, 'desc' => isset($d['P'][$code]['DESCRIPTION'][$i]) ? $d['P'][$code]['DESCRIPTION'][$i] : '');
		}
	}
	return $out;
}

// Ссылка «Редактировать главную» в режиме правки для администратора.
function sk_home_edit_button()
{
	global $APPLICATION, $USER;
	$d = sk_home_props();
	if (!$d['ID'] || !is_object($USER) || !$USER->IsAdmin() || !$APPLICATION->GetShowIncludeAreas()) return '';
	return '<a class="sk-home-edit" href="/bitrix/admin/iblock_element_edit.php?IBLOCK_ID=' . $d['IBLOCK_ID'] . '&type=info&ID=' . $d['ID'] . '&lang=ru" target="_blank">✎ Редактировать главную</a>';
}

if (!function_exists('sk_seo_end_buffer')) {
	function sk_seo_end_buffer(&$content)
	{
		if (!is_string($content) || $content === '') {
			return;
		}
		// товар без цены: убираем «за 0 руб.» из title и «Цена 0 руб.» из description (16.12.2026)
		$headEnd = stripos($content, '</head>');
		if ($headEnd !== false) {
			$head = substr($content, 0, $headEnd);
			if (strpos($head, ' 0 руб.') !== false) {
				$fixed = preg_replace(array('#\s+за 0 руб\.#u', '#Цена 0 руб\.,\s*наличие#u'), array('', 'Наличие'), $head);
				if (is_string($fixed)) {
					$content = $fixed . substr($content, $headEnd);
				}
			}
		}
		// «Заказ оформлен» не должен попадать в поиск
		if (isset($GLOBALS['APPLICATION']) && is_object($GLOBALS['APPLICATION']) && $GLOBALS['APPLICATION']->GetCurPage(true) === '/order.php') {
			$tmp = preg_replace('#<meta\s+name="robots"\s+content="[^"]*"#i', '<meta name="robots" content="noindex, nofollow"', $content, 1);
			if (is_string($tmp)) {
				$content = $tmp;
			}
		}
		if (preg_match('#<title[^>]*>(.*?)</title>#is', $content, $m)) {
			$title = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8'));
			if ($title !== '') {
				$safe = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
				$tmp = preg_replace('#<meta\s+property=["\']og:title["\']\s+content=["\'][^"\']*["\'][^>]*>#is', '<meta property="og:title" content="'.$safe.'" />', $content, 1);
				if (is_string($tmp)) {
					$content = $tmp;
				}
			}
		}
		if (preg_match('#<meta\s+name=["\']description["\']\s+content=["\']([^"\']*)["\']#is', $content, $m) || preg_match('#<meta\s+content=["\']([^"\']*)["\']\s+name=["\']description["\']#is', $content, $m)) {
			$desc = trim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'));
			if ($desc !== '') {
				$safe = htmlspecialchars($desc, ENT_QUOTES, 'UTF-8');
				$tmp = preg_replace('#<meta\s+property=["\']og:description["\']\s+content=["\'][^"\']*["\'][^>]*>#is', '<meta property="og:description" content="'.$safe.'" />', $content, 1);
				if (is_string($tmp)) {
					$content = $tmp;
				}
			}
		}
		if (stripos($content, 'rel="canonical"') === false && stripos($content, "rel='canonical'") === false) {
			$path = '/';
			if (isset($GLOBALS['APPLICATION']) && is_object($GLOBALS['APPLICATION'])) {
				$cur = $GLOBALS['APPLICATION']->GetCurPage(false);
				if (is_string($cur) && $cur !== '') {
					$path = $cur;
				}
			}
			$tag = '<link rel="canonical" href="https://stroy-krovlya26.ru'.htmlspecialchars($path, ENT_QUOTES, 'UTF-8').'" />';
			$tmp = preg_replace('#</head>#i', $tag."\n</head>", $content, 1);
			if (is_string($tmp)) {
				$content = $tmp;
			}
		}
	}
	AddEventHandler('main', 'OnEndBufferContent', 'sk_seo_end_buffer');
}
