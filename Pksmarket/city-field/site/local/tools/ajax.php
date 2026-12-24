<?php
define("NO_KEEP_STATISTIC", true);
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

//AddMessage2Log($_REQUEST);

if(isset($_REQUEST['action']) && !empty($_REQUEST['action'])){
	switch($_REQUEST['action']){
		case 'un_subscribe_all':
			header("Content-type: application/json; charset=utf-8");
			$_SESSION['SUBSCRIBE_PRODUCT']['LIST_PRODUCT_ID'] = array();
			echo json_encode(array());
		break;
		case 'followers-add':
			echo add_followers($_REQUEST);
		break;
		case 'followers-delete':
			echo delete_followers($_REQUEST);
		break;
		case 'followers-reset':
			echo reset_followers();
		break;
		case 'reset-1c-import':
			unset($_SESSION['BX_CML2_IMPORT']);
		break;
		case 'send-form':
			header("Content-type: application/json; charset=utf-8");
			require_once $_SERVER["DOCUMENT_ROOT"]."/local/templates/pks/recaptcha.php";
			$captchaToken = isset($_POST['g-recaptcha-response']) ? (string)$_POST['g-recaptcha-response'] : '';
			if (!pks_recaptcha_verify($captchaToken, 'lead')) {
				echo json_encode(array(
					'status' => 'error',
					'fields' => array(),
					'msg' => 'Не удалось подтвердить, что заявку отправил человек. Обновите страницу и попробуйте ещё раз.',
				), JSON_UNESCAPED_UNICODE);
				break;
			}
			unset($_POST['g-recaptcha-response']);
			// повторный клик / повторная отправка той же заявки за 2 минуты — не дублировать письмо, TG и сделку
			$leadKey = md5(implode('|', array_map('strval', array(@$_POST['form-title'], @$_POST['usr-tel'], @$_POST['usr-mail'], @$_POST['usr-name'], @$_POST['usr-goods']))));
			if (isset($_SESSION['PKS_LEAD_SENT'][$leadKey]) && time() - $_SESSION['PKS_LEAD_SENT'][$leadKey] < 120) {
				echo json_encode(array('status' => 'success', 'fields' => array(), 'msg' => 'Ваше сообщение успешно отправлено'), JSON_UNESCAPED_UNICODE);
				break;
			}
			$_SESSION['PKS_LEAD_SENT'][$leadKey] = time();
			$reply = sendForm($_POST);
			// TG и Б24 — здесь же, а не вторым запросом из браузера: тот терялся (сессия, уход на /thanks/)
			if (trim(@$_POST['usr-tel'] . @$_POST['usr-mail'] . @$_POST['usr-name']) !== '') {
				@ignore_user_abort(true);
				$_POST['page-url'] = isset($_SERVER['HTTP_REFERER']) ? (string)$_SERVER['HTTP_REFERER'] : '';
				require_once $_SERVER["DOCUMENT_ROOT"]."/local/templates/pks/pks-telegram.php";
				require_once $_SERVER["DOCUMENT_ROOT"]."/local/templates/pks/pks-b24.php";
				try {
					pks_telegram_send_lead($_POST);
				} catch (\Throwable $e) {
				}
				try {
					pks_b24_send_lead($_POST);
				} catch (\Throwable $e) {
					pks_b24_log_error('send_lead: ' . $e->getMessage());
				}
			}
			echo $reply;
		break;
		case 'buy-product':
			header("Content-type: application/json; charset=utf-8");
			echo buy_product($_REQUEST);
		break;
		case 'set-view':
			$_SESSION['catalog_view'] = $_REQUEST['view'];
		break;
		case 'set-sort':
			$_SESSION['catalog_sort'] = $_REQUEST['sort'];
			$_SESSION['catalog_order'] = $_REQUEST['order'];
		break;
		case 'remove-basket':
			echo remove_basket($_REQUEST);
		break;
		case 'delay-basket':
			echo delay_basket($_REQUEST);
		break;
		case 'up-item-cart':
			echo up_item_cart($_REQUEST);
		break;
		case 'down-item-cart':
			echo down_item_cart($_REQUEST);
		break;
		case 'input-item-cart':
			echo input_item_cart($_REQUEST);
		break;
		
		case 'set-search-city':
			header("Content-type: application/json; charset=utf-8");
			$_SESSION['USER_SELECTED_CITY_NAME'] = $_REQUEST['city'];
			setCurrentCityByName($_SESSION['USER_SELECTED_CITY_NAME']);
			echo json_encode([], JSON_UNESCAPED_UNICODE);
		break;
		case 'search-city':
			header("Content-type: application/json; charset=utf-8");
			echo json_encode(GetAddressDD($_REQUEST['city']), JSON_UNESCAPED_UNICODE);
		break;
		case 'set-geolocation':
			$NearCity = GetNearCity($_REQUEST);
			if(!isset($_SESSION['FIRST_CITIES_SET'])){
				$_SESSION['CITIES_SLUG'] = $NearCity['CODE'];
				$_SESSION['FIRST_CITIES_SET'] = 'Y';
				header("Content-type: application/json; charset=utf-8");
				echo json_encode([
					'FIRST_CITIES_SET' => "Y",
					'LINK' => $NearCity['PROPERTY_LINK_VALUE'],
				]); 
			}
		break;
		case 'set-city':
			echo setCurrentCityFV($_REQUEST['city']);
		break;
	}
}

function delay_basket($param){
	CModule::IncludeModule("sale");
	$basket = \Bitrix\Sale\Basket::loadItemsForFUser(\Bitrix\Sale\Fuser::getId(), \Bitrix\Main\Context::getCurrent()->getSite());
	foreach($basket as $basketItem){
		if($basketItem->getId() == $param['cart_id']){
			$basketItem->setFields(['DELAY' => $param['delay']]);
		}
	}
	$basket->save();
}

function remove_basket($param){
	CModule::IncludeModule("sale");
	$basket = \Bitrix\Sale\Basket::loadItemsForFUser(\Bitrix\Sale\Fuser::getId(), \Bitrix\Main\Context::getCurrent()->getSite());
	foreach($basket as $basketItem){
		if($basketItem->getId() == $param['cart_id']){
			$basketItem->delete();
		}
	}
	$basket->save();
}

function input_item_cart($param){
	CModule::IncludeModule("sale");
	$basket = \Bitrix\Sale\Basket::loadItemsForFUser(\Bitrix\Sale\Fuser::getId(), \Bitrix\Main\Context::getCurrent()->getSite());
	foreach($basket as $basketItem){
		if($basketItem->getId() == $param['cart_id']){
			$basketItem->setFields(['QUANTITY' => (int)$param['quantity']]);
		}
	}
	$basket->save();
}

function down_item_cart($param){
	CModule::IncludeModule("sale");
	$basket = \Bitrix\Sale\Basket::loadItemsForFUser(\Bitrix\Sale\Fuser::getId(), \Bitrix\Main\Context::getCurrent()->getSite());
	foreach($basket as $basketItem){
		if($basketItem->getId() == $param['cart_id']){
			$basketItem->setFields(['QUANTITY' => $basketItem->getQuantity() - 1]);
		}
	}
	$basket->save();
}

function up_item_cart($param){
	CModule::IncludeModule("sale");
	$basket = \Bitrix\Sale\Basket::loadItemsForFUser(\Bitrix\Sale\Fuser::getId(), \Bitrix\Main\Context::getCurrent()->getSite());
	foreach($basket as $basketItem){
		if($basketItem->getId() == $param['cart_id']){
			$basketItem->setFields(['QUANTITY' => $basketItem->getQuantity() + 1]);
		}
	}
	$basket->save();
}

function sendForm($param){
	global $USER;
	
	$form_param = $param;
	
	$reply = array(
		'status' => 'success',//error
		'fields' => array(),
		'msg' => 'Ваше сообщение успешно отправлено',
		'param' => $form_param,
	);
	
	$filesId = [];
	if($_FILES['file'] && !empty($_FILES['file']['tmp_name'][0])){
		if(is_array($_FILES['file']['tmp_name'])){
			$files = [];
			foreach($_FILES['file'] as $k => $l) {
				foreach($l as $i => $v) {
					$files[$i][$k] = $v;
				}
			}
			$_FILES['file'] = $files;
			foreach($_FILES['file'] as $file){
				$filesId[] = CFile::SaveFile($file, "mailatt");
			}
		}
		else{
			$filesId[] = CFile::SaveFile($_FILES['file'], "mailatt");
		}
	}
	
	if($reply['status'] == 'success'){
		$form_title = $form_param['form-title'];
		$form_name = $form_param['form-name'];
		unset($form_param['action']);
		unset($form_param['form-name']);
		unset($form_param['form-title']);
		
		$form_param['USER_IP'] = GetIP();
		$form_param['DATE'] = date('Y-m-d H:i:s');
		$form_param['HTTP_REFERER'] = $_SERVER["HTTP_REFERER"];
		
		// город и подписи полей, чтобы менеджер видел в письме, что откуда
		$b24Lib = $_SERVER["DOCUMENT_ROOT"]."/local/templates/pks/pks-b24.php";
		if(is_file($b24Lib)) require_once $b24Lib;
		// город, выбранный в форме, главнее домена; отдельной строкой ниже не дублируем
		$city = function_exists('pks_b24_form_city') ? pks_b24_form_city($form_param) : '';
		if($city === '' && function_exists('pks_b24_city_name')) $city = pks_b24_city_name();
		unset($form_param['usr-city']);
		$labels = array(
			'usr-name' => 'Имя', 'usr-tel' => 'Телефон', 'usr-mail' => 'Почта', 'usr-company' => 'Компания',
			'usr-goods' => 'Товар', 'usr-msg' => 'Сообщение', 'soglasie-mob' => 'Согласие',
			'USER_IP' => 'IP', 'DATE' => 'Дата', 'HTTP_REFERER' => 'Страница',
		);
		$lines = array('Город: '.htmlspecialcharsbx($city ? $city : $_SERVER['HTTP_HOST']));
		foreach($form_param as $key => $value){
			if(is_array($value)) $value = implode(', ', $value);
			$lines[] = (isset($labels[$key]) ? $labels[$key] : htmlspecialcharsbx($key)).': '.htmlspecialcharsbx($value);
		}
		
		if(!empty($filesId)){
			\Bitrix\Main\Mail\Event::sendImmediate(array(
				"EVENT_NAME" => "SEND_FORM",
				"LID" => "s1",
				"LANGUAGE_ID" => "ru",
				"C_FIELDS" => array(
					'EMAIL' => COption::GetOptionString("main", "email_from"),
					'TITLE' => $form_title,
					'FIELDS' => implode('<br> ', $lines),
				),
				"FILE" => $filesId,
			));
			//CFile::Delete($filesId);
		}
		else{
			\Bitrix\Main\Mail\Event::send(array(
				"EVENT_NAME" => "SEND_FORM",
				"LID" => "s1",
				"LANGUAGE_ID" => "ru",
				"C_FIELDS" => array(
					'EMAIL' => COption::GetOptionString("main", "email_from"),
					'TITLE' => $form_title,
					'FIELDS' => implode('<br> ', $lines),
				)
			));
		}
		/*
		CModule::IncludeModule("iblock");
		$el = new CIBlockElement;
		$arLoadProductArray = Array(
			"IBLOCK_SECTION_ID" => false,
			"IBLOCK_ID" => 41,
			"NAME" => $form_title,
			"ACTIVE" => "Y",
			"PREVIEW_TEXT" => implode('<br> ', $form_param),
			"PREVIEW_TEXT_TYPE" => 'html',
		);
		$el->Add($arLoadProductArray);
		*/
	}
	
	return json_encode($reply);
	
}

function add_followers($param){
	
	$followers = $_SESSION['followers'];
	$followers[] = (int)$param['product_id'];
	array_unique($followers);
	$_SESSION['followers'] = $followers;
	
	set_followers();
	
	return count($_SESSION['followers']);
}
function delete_followers($param){
	
	$followers = array();
	if(!isset($_SESSION['followers']) || !is_array($_SESSION['followers'])) $_SESSION['followers'] = array();
	foreach($_SESSION['followers'] as $elem){
		if($elem <> (int)$param['product_id']) $followers[] = $elem;
	}
	$_SESSION['followers'] = $followers;
	
	set_followers();
	
	return count($_SESSION['followers']);
}
function reset_followers(){
	
	$_SESSION['followers'] = array();
	set_followers();
	
	return count($_SESSION['followers']);
}

function buy_product($param){
	global $APPLICATION;
	CModule::IncludeModule("iblock");
	CModule::IncludeModule("catalog");
	$reply = [];
	$arFields = CIBlockElement::GetByID((int)$param['product_id'])->GetNext();
	//$reply = Add2BasketByProductID((int)$param['product_id'], (int)$param['quantity'], ['NAME' => $arFields['PREVIEW_TEXT']], []);
	$addResult = Add2BasketByProductID((int)$param['product_id'], (int)$param['quantity'], ['PRODUCT_PROVIDER_CLASS' => 'CCatalogProductProviderCustom'], []);
	if(!$addResult){
		$strError = '';
		if($ex = $APPLICATION->GetException()){
			$strError = $ex->GetString();
		}
		$reply = [
			'status' => 'error',
			'msg' => sprintf('Ошибка добавления товара %s в корзину: %s', $arFields['NAME'], $strError),
		];
	}
	else{
		
		$user_cart = [];
		$basket = \Bitrix\Sale\Basket::loadItemsForFUser(\Bitrix\Sale\Fuser::getId(), SITE_ID);
		foreach($basket as $basketItem){
			$user_cart[$basketItem->getProductId()] = $basketItem->getQuantity();
		}
		
		$reply = [
			'status' => 'success',
			'msg' => sprintf('Товар %s успешно добавлен в корзину', $arFields['NAME']),
			'quantity' => $user_cart[$param['product_id']],
		];
	}
	return json_encode($reply);
}

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/epilog_after.php");
?>