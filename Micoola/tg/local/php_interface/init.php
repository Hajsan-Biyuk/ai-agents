<?php
use Bitrix\Main,
	Bitrix\Main\Localization\Loc as Loc,
	Bitrix\Main\Loader,
	Bitrix\Main\Config\Option,
	Bitrix\Sale\Delivery,
	Bitrix\Sale\PaySystem,
	Bitrix\Sale,
	Bitrix\Sale\Order,
	Bitrix\Sale\DiscountCouponsManager,
	Bitrix\Main\Context,
	Bitrix\Main\Entity,
	Bitrix\Highloadblock as HL;

//COption::SetOptionString("catalog", "DEFAULT_SKIP_SOURCE_CHECK", "Y");
//COption::SetOptionString("sale", "secure_1c_exchange", "N");
//https://polyana.ru/bitrix/admin/1c_exchange.php?type=catalog&mode=import&filename=offers.xml

// https://polyana.ru/bitrix/admin/1c_exchange.php?type=sale&mode=checkauth
// https://polyana.ru/bitrix/admin/1c_exchange.php?type=sale&mode=init&sessid=f202a0078ff4ac079b4a2d2446e9ddde
// https://polyana.ru/bitrix/admin/1c_exchange.php?type=sale&mode=query&sessid=f202a0078ff4ac079b4a2d2446e9ddde
// https://polyana.ru/bitrix/admin/1c_exchange.php?type=sale&mode=import&filename=1c_test/orders.xml


define("LOG_FILENAME", $_SERVER["DOCUMENT_ROOT"]."/_fvlogsfv_/_". date('Y_m_d') ."_user.log");
//AddMessage2Log();

define("SITE_URL", ((!empty($_SERVER['HTTPS'])) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST']);
define("SITE_PATH", $_SERVER['DOCUMENT_ROOT']);
define("TMPL_URL", ((!empty($_SERVER['HTTPS'])) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/local/templates/vekko');
define("TMPL_PATH", $_SERVER['DOCUMENT_ROOT'] . '/local/templates/vekko');
define("CATALOG", 2);


define("SOGLASIE", 'Я даю <a href="/soglasie/">согласие</a> на обработку моих персональных данных ООО "ВЕККО" (ИНН: 2369001128) в целях обработки заявки и обратной связи. Политика конфиденциальности — <a href="/privacy-policy/">по ссылке.</a>');


define("AMOUNT_GREEEN", 10);
define("AMOUNT_YELLOW", 0);


function setSessionParams(){
	if(!isset($_SESSION['catalog_view'])) $_SESSION['catalog_view'] = 'card';
	if(!isset($_SESSION['catalog_sort'])) $_SESSION['catalog_sort'] = 'NAME';
	if(!isset($_SESSION['catalog_order'])) $_SESSION['catalog_order'] = 'ASC';
}

function getHLList($HL, $FIELD = 'ID'){
	$reply = [];
	$hlblock = HL\HighloadBlockTable::getById($HL)->fetch();
	$entity = HL\HighloadBlockTable::compileEntity($hlblock);
	$entity_data_class = $entity->getDataClass();
	$rsData = $entity_data_class::getList(["select" => ["*"], "order" => ["ID" => "ASC"], "filter" => []]);
	while($arData = $rsData->Fetch()){
		$reply[$arData[$FIELD]] = $arData;
	}
	return $reply;
}
function getHLToName($HL, $NAME){
	foreach($HL as $elem){
		if($elem['UF_NAME'] == $NAME) return $elem;
	}
	return false;
}

function is_followers($priduct_id){
	global $USER;
	if($USER->IsAuthorized()){
		$arUser = CUser::GetByID($USER->GetID())->Fetch();
		if(!is_array($arUser['UF_FAVORITE'])) $arUser['UF_FAVORITE'] = [];
		return in_array($priduct_id, $arUser['UF_FAVORITE']);
	}
	else{
		if(!isset($_SESSION['followers']) || !is_array($_SESSION['followers'])) $_SESSION['followers'] = [];
		return in_array($priduct_id, $_SESSION['followers']);
	}
}

function set_followers(){
	if(!isset($_SESSION['followers']) || !is_array($_SESSION['followers'])) $_SESSION['followers'] = [];
	
	if(!isset($_SESSION['followers'])){
		if(!isset($_COOKIE['followers'])) $_SESSION['followers'] = array();
		else $_SESSION['followers'] = json_decode($_COOKIE['followers']);
	}
	else{
		setcookie('followers', json_encode($_SESSION['followers']), time() + 31536000, '/');
	}
}
set_followers();


function SetPopularProduct(){
	$popular = [];
	CModule::IncludeModule('iblock');
	CModule::IncludeModule('sale');
	$dbRes = \Bitrix\Sale\Order::getList(['filter' => [">=DATE_INSERT" => date('d.m.Y 00:00:00', strtotime("-1 months")), "@STATUS_ID" => ["N", "P", "F"], "CANCELED" => "N"], 'order' => ['ID']]);
	while($arOrder = $dbRes->fetch()){
		$order = \Bitrix\Sale\Order::load($arOrder['ID']);
		$basket = $order->getBasket();
		$basketItems = $basket->getBasketItems();
		foreach($basketItems as $basketItem){
			if(isset($popular[$basketItem->getProductId()])){
				$popular[$basketItem->getProductId()] += 1;
			}
			else{
				$popular[$basketItem->getProductId()] = 1;
			}
		}
	}

	arsort($popular);
	
	if(!empty($popular)){
		$res = CIBlockElement::GetList([], ['IBLOCK_ID' => CATALOG, 'PROPERTY_POPULAR_VALUE' => 'Да'], false, false, ['ID']);
		while($arProduct = $res->GetNext()){
			CIBlockElement::SetPropertyValueCode($arProduct['ID'], 'POPULAR', null);
			//echo $arProduct['ID'] . '<br>';
		}
		$i = 0;
		foreach($popular as $key => $elem){
			if($i >= 100) break;
			$el_res = CIBlockElement::GetByID($key);
			if($ar_el = $el_res->GetNext()){
				CIBlockElement::SetPropertyValueCode($key, 'POPULAR', 40341);
				//echo $key . '<br>';
				$i++;
			}
		}
	}
}
function SetAmountProps(){
	CModule::IncludeModule('iblock');
	CModule::IncludeModule('catalog');
	$res = CIBlockElement::GetList([], ["IBLOCK_ID" => CATALOG], ['ID']);
	while($ar_fields = $res->GetNext()){
		$arProduct = CCatalogProduct::GetByID($ar_fields['ID']);
		CIBlockElement::SetPropertyValueCode($ar_fields['ID'], 'AMOUNT', $arProduct['QUANTITY'] > 0 ? 40338 : 40339);
	}
}
function SetEmptyPrice(){
	CModule::IncludeModule('iblock');
	CModule::IncludeModule('catalog');
	$res = CIBlockElement::GetList([], ["IBLOCK_ID" => CATALOG], ['ID']);
	$i = 0;
	while($ar_fields = $res->GetNext()){
		$allProductPrices = \Bitrix\Catalog\PriceTable::getList(["filter" => ["PRODUCT_ID" => $ar_fields['ID']]])->fetchAll();
		if(empty($allProductPrices)){
			$priceData = [
				'PRODUCT_ID' => $ar_fields['ID'],
				'CATALOG_GROUP_ID' => 1,
				'PRICE' => 0.01,
				'CURRENCY' => 'RUB',
			];
			\Bitrix\Catalog\Model\Price::add($priceData);
			$i++;
		}
	}
	//echo $i;
}

function SetValumeProduct(){
	CModule::IncludeModule('iblock');
	$res = CIBlockElement::GetList([], ["IBLOCK_ID" => CATALOG], ['ID']);
	while($ar_fields = $res->GetNext()){
		$resProp = CIBlockElement::GetProperty(CATALOG, $ar_fields['ID'], [], ["CODE" => "CML2_TRAITS"]);
		while($arProp = $resProp->GetNext()){
			if($arProp['DESCRIPTION'] == 'Объем'){
				CIBlockElement::SetPropertyValueCode($ar_fields['ID'], 'VALUME', $arProp['VALUE']);
				//echo $ar_fields['ID'];
				break;
			}
		}
	}
}

function getTempOrder($paySystemId = 2, $deliveryId = 2){
	global $USER;
	CModule::IncludeModule("sale");
	
	$order = \Bitrix\Sale\Order::create(SITE_ID, ($USER->IsAuthorized() ? $USER->GetID() : \Bitrix\Sale\Fuser::getId()));
	$order->setPersonTypeId(1);
	
	$basket = \Bitrix\Sale\Basket::loadItemsForFUser(\Bitrix\Sale\Fuser::getId(), SITE_ID);
	$availableBasket = $basket->getOrderableItems();
	$order->appendBasket($availableBasket);
	
	$shipmentCollection = $order->getShipmentCollection();
	$shipment = $shipmentCollection->createItem(
		\Bitrix\Sale\Delivery\Services\Manager::getObjectById($deliveryId)
	);
	$shipmentItemCollection = $shipment->getShipmentItemCollection();
	foreach($availableBasket as $basketItem){
		$item = $shipmentItemCollection->createItem($basketItem);
		$item->setQuantity($basketItem->getQuantity());
	}
	
	$paymentCollection = $order->getPaymentCollection();
	$payment = $paymentCollection->createItem(\Bitrix\Sale\PaySystem\Manager::getObjectById($paySystemId));
	$payment->setField('SUM', $order->getPrice());
	
	return $order;
}

function num_word($value, $words, $show = true){
	$num = $value % 100;
	if($num > 19){
		$num = $num % 10;
	}
	$out = ($show) ?  $value . ' ' : '';
	switch($num){
		case 1: $out .= $words[0]; break;
		case 2:
		case 3:
		case 4: $out .= $words[1]; break;
		default: $out .= $words[2]; break;
	}
	return $out;
}

AddEventHandler("main", "onEndBufferContent", "replace_tags_citys");
function replace_tags_citys(&$content){
	$url = $_SERVER['REQUEST_URI'];
	$url = explode('?', $url);
	$url = $url[0];
	
	if(!defined("ADMIN_SECTION")){
		if(!isset($_SESSION['CITIES_SLUG']) || empty($_SESSION['CITIES_SLUG'])) $_SESSION['CITIES_SLUG'] = 'moscow';
		CModule::IncludeModule('iblock');
		$res = CIBlockElement::GetList(["SORT" => "ASC"], ['IBLOCK_ID' => 11, '=CODE' => $_SESSION['CITIES_SLUG']], false, false, ['*', 'PROPERTY_TAGS', 'PROPERTY_LINK']);
		$tags = []; $replace = [];
		if($row = $res->GetNext()){
			foreach($row['~PROPERTY_TAGS_VALUE'] as $key => $elem){
				$tags[] = $row['PROPERTY_TAGS_DESCRIPTION'][$key];
				$replace[] = $elem['TEXT'];
			}
		}
		$content = str_replace($tags, $replace, $content);
	}
}
function getCities(){
	CModule::IncludeModule('iblock');
	$cities = [];
	$res = CIBlockElement::GetList(["SORT" => "ASC"], ['IBLOCK_ID' => 11, 'ACTIVE' => 'Y'], false, false, ['*', 'PROPERTY_TAGS', 'PROPERTY_LINK']);
	while($city = $res->GetNext()){
		if($city['CODE'] == 'not_city') continue;
		$cities[$city['CODE']] = $city;
	}
	return $cities;
}
function getCurrentCityInfo(){
	CModule::IncludeModule('iblock');
	$cities = [];
	$res = CIBlockElement::GetList(["SORT" => "ASC"], ['IBLOCK_ID' => 11, 'ACTIVE' => 'Y', '=CODE' => $_SESSION['CITIES_SLUG']], false, false, ['*', 'PROPERTY_TAGS', 'PROPERTY_LINK']);
	if($city = $res->GetNext()){
		if($city['CODE'] == 'not_city') $city['NAME'] = $_SESSION['USER_SELECTED_CITY_NAME'];
		return $city;
	}
}
function setCurrentCityFV($slug){
	CModule::IncludeModule('iblock');
	$res = CIBlockElement::GetList([], ['IBLOCK_ID' => 11, 'ACTIVE' => 'Y', '=CODE' => $slug], false, false, ['CODE']);
	if($city = $res->GetNext()){
		$_SESSION['CITIES_SLUG'] = $city['CODE'];
	}
	return $_SESSION['CITIES_SLUG'];
}
function setCurrentCityByName($name){
	CModule::IncludeModule('iblock');
	$res = CIBlockElement::GetList([], ['IBLOCK_ID' => 11, 'ACTIVE' => 'Y', '=NAME' => $name], false, false, ['CODE']);
	if($city = $res->GetNext()){
		$_SESSION['CITIES_SLUG'] = $city['CODE'];
	}
	else{
		$_SESSION['CITIES_SLUG'] = 'not_city';
	}
	return $_SESSION['CITIES_SLUG'];
}
function getCurrentCity(){
	return $_SESSION['CITIES_SLUG'];
}

function GetNearCity($geo_info){
	CModule::IncludeModule("iblock");
	$MinDistanceCity = false;
	if(isset($geo_info['city']) && !empty($geo_info['city'])){
		$res = CIBlockElement::GetList([], ['IBLOCK_ID' => 11, 'ACTIVE' => 'Y', 'NAME' => $geo_info['city']], false, false, ['*', 'PROPERTY_LINK']);
		if($MinDistanceCity = $res->GetNext()){}
		else{
			$res = CIBlockElement::GetList([], ['IBLOCK_ID' => 11, 'ACTIVE' => 'Y'], false, false, ['*', 'PROPERTY_LAT', 'PROPERTY_LON', 'PROPERTY_LINK']);
			$distance_citys = [];
			while($ob = $res->GetNext()){
				$distance = distance($geo_info['lat'], $geo_info['lon'], $ob['PROPERTY_LAT_VALUE'], $ob['PROPERTY_LON_VALUE']);
				$distance_citys[$distance] = $ob;
			}
			ksort($distance_citys);
			$MinDistanceCity = array_shift($distance_citys);
		}
	}
	else{
		$res = CIBlockElement::GetList([], ['IBLOCK_ID' => 11, 'ID' => 355], false, false, ['*']);
		if($MinDistanceCity = $res->GetNext()){}
	}
	return $MinDistanceCity;
}
function distance($lat1, $lng1, $lat2, $lng2){
	$lat1=deg2rad($lat1);
	$lng1=deg2rad($lng1);
	$lat2=deg2rad($lat2);
	$lng2=deg2rad($lng2);
	$delta_lat=($lat2 - $lat1);
	$delta_lng=($lng2 - $lng1);
	return round(6378137 * acos(cos($lat1) * cos($lat2) * cos($lng1 - $lng2) + sin($lat1) * sin($lat2)));
}

function random_number($length = 6){
	$arr = array('1', '2', '3', '4', '5', '6', '7', '8', '9', '0');
	$res = '';
	for($i = 0; $i < $length; $i++){
		$res .= $arr[random_int(0, count($arr) - 1)];
	}
	return $res;
}

function send_sms($param){
	include_once $_SERVER["DOCUMENT_ROOT"] . '/local/sms/sms.ru.php';
	$smsru = new SMSRU('14C96695-B8F2-60E4-809B-293EE28BE17F');
	$data = new stdClass();
	$data->to = $param['to'];
	$data->text = $param['sms'];
	//$data->from = '';
	// $data->time = time() + 7*60*60; // Отложить отправку на 7 часов
	// $data->translit = 1; // Перевести все русские символы в латиницу (позволяет сэкономить на длине СМС)
	// $data->test = 1; // Позволяет выполнить запрос в тестовом режиме без реальной отправки сообщения
	// $data->partner_id = '1'; // Можно указать ваш ID партнера, если вы интегрируете код в чужую систему
	// $data->ip = '89.100.111.222'; // IP адрес пользователя, в случае если вы отправляете код авторизации ему на номер в ответ на его запрос (к примеру, при регистрации). В случае аттаки на ваш сайт, наша система сможет помочь с защитой.
	$sms = $smsru->send_one($data);
	//AddMessage2Log($sms);
	if($sms->status == "OK"){
		// echo "Сообщение отправлено успешно. ";
		// echo "ID сообщения: $sms->sms_id. ";
		// echo "Ваш новый баланс: $sms->balance";
	}else{
		// echo "Сообщение не отправлено. ";
		// echo "Код ошибки: $sms->status_code. ";
		// echo "Текст ошибки: $sms->status_text.";
	}
	return $sms;
}

function FVGetIP(){
	if(!empty($_SERVER['HTTP_CLIENT_IP'])){
		$ip = $_SERVER['HTTP_CLIENT_IP'];
	}
	elseif(!empty($_SERVER['HTTP_X_FORWARDED_FOR'])){
		$ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
	}
	else{
		$ip = $_SERVER['REMOTE_ADDR'];
	}
	return $ip;
}

function GetUserGeoIP($IP){
	$ipwhois = [];
	//return $ipwhois;
	if(!is_bot()){
		include 'dadata.php';
		$token = "2bdffe0e8a3bda624bf740d0316a6434efcf3a59";
		$secret = "57557c1fd508f9bce1d714378c95b61b384bd6e3";
		
		if(isset($_SESSION['ipwhois']) && !empty($_SESSION['ipwhois'])){
			$ipwhois = $_SESSION['ipwhois'];
		}
		elseif(isset($_COOKIE['ipwhois']) && !empty($_COOKIE['ipwhois'])){
			$ipwhois = explode('|', $_COOKIE['ipwhois']);
		}
		else{
			$dadata = new Dadata($token, $secret);
			$dadata->init();
			$result = $dadata->iplocate($IP);
			
			$ipwhois = $result['location']['data'];
			$_SESSION['ipwhois'] = [$ipwhois['city'], $ipwhois['geo_lat'], $ipwhois['geo_lon']];
			setcookie('ipwhois', implode('|', [$ipwhois['city'], $ipwhois['geo_lat'], $ipwhois['geo_lon']]), time() + 60 * 60 * 24 * 30, '/');
			AddMessage2Log([$_SERVER['GEOIP_COUNTRY_NAME'],$_SERVER['GEOIP_CITY'],$_SERVER['GEOIP_ADDR'],$_SERVER['HTTP_USER_AGENT']]);
			$dadata->close();
		}
	}
	return $ipwhois;
}

function GetCompanyINN($INN){
	include 'dadata.php';
	$token = "2bdffe0e8a3bda624bf740d0316a6434efcf3a59";
	$secret = "57557c1fd508f9bce1d714378c95b61b384bd6e3";
	$dadata = new Dadata($token, $secret);
	$dadata->init();
	$result = $dadata->suggest("party", ["query" => $INN, "count" => 6]);
	if(isset($result['suggestions']) && !empty($result['suggestions']))
		return $result['suggestions'];
	else
		return false;
}

function GetAddressDD($ADDRESS){
	include 'dadata.php';
	$token = "2bdffe0e8a3bda624bf740d0316a6434efcf3a59";
	$secret = "57557c1fd508f9bce1d714378c95b61b384bd6e3";
	$dadata = new Dadata($token, $secret);
	$dadata->init();
	$result = $dadata->suggest("address", ["query" => $ADDRESS, "count" => 6, "locations" => ["country_iso_code" => "RU", "city_type_full" => "город"]]);
	if(isset($result['suggestions']) && !empty($result['suggestions']))
		return $result['suggestions'];
	else
		return $result;
}

// Sheer 11.12.2026: заявки с форм и новые заказы → Telegram «Заявки/ВЕККО CC» (источник шифром)
require_once __DIR__ . '/include/micoola_tg.php';
\Bitrix\Main\EventManager::getInstance()->addEventHandler('sale', 'OnSaleOrderSaved', ['MicoolaTg', 'onOrderSaved']);
