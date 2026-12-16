<?
use Bitrix\Highloadblock\HighloadBlockTable as HLBT;
define("LOG_FILENAME", $_SERVER["DOCUMENT_ROOT"]."/log.txt");
// Кеш компонентов с тегами: правка инфоблока или обмен 1С сбрасывает кеш каталога
if (!defined('BX_COMP_MANAGED_CACHE')) define('BX_COMP_MANAGED_CACHE', true);



AddEventHandler("sale", "OnOrderNewSendEmail", "OnOrderNewSendEmailHandler");
function OnOrderNewSendEmailHandler($orderID, &$eventName, &$arFields){
    CModule::IncludeModule('sale');
	$order = \Bitrix\Sale\Order::load($orderID);
	
	$propertyCollection = $order->getPropertyCollection();
	$tempProperty = $propertyCollection->getArray();
	$propertysOrder = [];
	foreach($tempProperty['properties'] as $elem){
		$propertysOrder[$elem['CODE']] = $elem;
	}
	
	$store_id = false;
	$shipmentCollection = $order->getShipmentCollection();
	foreach($shipmentCollection as $shipment){
        $store_id = $shipment->getStoreId();
        if($store_id) break;
    }
    if($store_id > 0){
		$dbResult = CCatalogStore::GetList([], ['ID' => $store_id], false, false, ['*']);
		if($arStore = $dbResult->GetNext()){
			$arFields['STORE_TITLE'] = $arStore['TITLE'];
		}
	}
	
	$arFields['FIO'] = $propertysOrder['FIO']['VALUE'][0];
	$arFields['EMAIL'] = $propertysOrder['EMAIL']['VALUE'][0];
	$arFields['PHONE'] = $propertysOrder['PHONE']['VALUE'][0];
	
	$arFields['USER_DESCRIPTION'] = $order->getField('USER_DESCRIPTION');
}



























AddEventHandler("iblock", "OnBeforeIBlockElementUpdate", "DoNotUpdate");
function DoNotUpdate(&$arFields){
	if($_SERVER["SCRIPT_NAME"] == '/bitrix/admin/1c_exchange.php'){
		if($arFields['IBLOCK_SECTION_ID'] !== 2000 && $arFields['IBLOCK_SECTION_ID'] !== 2007 && $arFields['IBLOCK_SECTION_ID'] !== 1497){
			unset($arFields["ACTIVE"]);
		}
	}
    if($_REQUEST['mode']=='import'){
        unset($arFields['PREVIEW_PICTURE']);
        unset($arFields['DETAIL_PICTURE']);
        unset($arFields['PREVIEW_TEXT']);
        unset($arFields['DETAIL_TEXT']);
		unset($arFields['NAME']);
		unset($arFields['IBLOCK_SECTION_ID']);
		unset($arFields['IBLOCK_SECTION']);
    }
	// else{
		// if(isset($arFields['VARIATIONS']) && !empty($arFields['VARIATIONS'])){
			
		// }
	// }
}
AddEventHandler("iblock", "OnBeforeIBlockElementAdd", "DoNotAdd");
function DoNotAdd(&$arFields){
    if($_REQUEST['mode']=='import'){
        //unset($arFields['PREVIEW_PICTURE']);
        //unset($arFields['DETAIL_PICTURE']);
        //unset($arFields['PREVIEW_TEXT']);
        //unset($arFields['DETAIL_TEXT']);
		$arFields['IBLOCK_SECTION_ID'] = 21;
		$arFields['IBLOCK_SECTION'] = array(21);
		if($arFields['IBLOCK_ID'] == 8){
			$arFields['IBLOCK_SECTION_ID'] = 30645;
			$arFields['IBLOCK_SECTION'] = array(30645);
		}
		//AddMessage2Log($arFields);
    }
}

AddEventHandler("iblock", "OnBeforeIBlockSectionUpdate", "DoNotSectionUpdate");
function DoNotSectionUpdate(&$arFields){
	if($_SERVER["SCRIPT_NAME"] == '/bitrix/admin/1c_exchange.php') unset($arFields["ACTIVE"]);
    // if($_REQUEST['mode']=='import'){
        // global $APPLICATION;
		// $APPLICATION->throwException(" Отмена обновления раздела. ( ID: " . $arFields["NAME"].") ");
		// return false;
    // }
}
AddEventHandler("iblock", "OnBeforeIBlockSectionAdd", "DoNotSectionAdd");
function DoNotSectionAdd(&$arFields){
	if($_SERVER["SCRIPT_NAME"] == '/bitrix/admin/1c_exchange.php') unset($arFields["ACTIVE"]);
    if($_REQUEST['mode']=='import'){
        global $APPLICATION;
		$APPLICATION->throwException(" Отмена добавления раздела. ( ID: " . $arFields["NAME"].") ");
		return false;
    }
}

\Bitrix\Main\EventManager::getInstance()->addEventHandlerCompatible('catalog', 'OnSuccessCatalogImport1C', function(){
	//del_alkogol();
});

function del_alkogol(){
	CModule::IncludeModule('iblock');
	$resIN = CIBlockSection::GetList(
		array(),
		array(
			'IBLOCK_ID' => 4,
			'CODE' => 'alkogol',
		),
		false,
		array('ID'),
		false
	);
	if($ar_fields = $resIN->GetNext()){
		CIBlockSection::Delete($ar_fields['ID']);
	}
}






function GetEntityDataClass($HlBlockId){
	if(empty($HlBlockId) || $HlBlockId < 1){
		return false;
	}
	$hlblock = HLBT::getById($HlBlockId)->fetch();
	$entity = HLBT::compileEntity($hlblock);
	$entity_data_class = $entity->getDataClass();
	return $entity_data_class;
}
function GetCountryPicture(){
	CModule::IncludeModule('highloadblock');
	$property_enums = GetEntityDataClass(4);
	$rsData = $property_enums::getList(array(
		'select' => array('*', 'UF_*')
	));
	$flag_country = array();
	while($enum_fields = $rsData->fetch()){
		$flag_country[$enum_fields['UF_NAME']] = CFile::GetPath($enum_fields['UF_FILE']);
	}
	return $flag_country;
}






function fv_get_basket(){
	$BasketItems = array();
	if(CModule::IncludeModule("catalog") && CModule::IncludeModule("sale")){
		// true = не создавать покупателя: иначе каждому боту новая запись в b_sale_fuser
		$fuserId = (int)CSaleBasket::GetBasketUserID(true);
		if($fuserId <= 0) return $BasketItems;
		$dbBasketItems = CSaleBasket::GetList(["NAME" => "ASC", "ID" => "ASC"], ["FUSER_ID" => $fuserId, "LID" => SITE_ID, "ORDER_ID" => NULL], false, false, array("*"));
		while($arItems = $dbBasketItems->Fetch()){
			$BasketItems[$arItems['PRODUCT_ID']] = $arItems;
		}
	}
	return $BasketItems;
}

AddEventHandler("search", "BeforeIndex", "BeforeIndexHandler"); 
function BeforeIndexHandler($arFields){
	if(!CModule::IncludeModule("iblock")) return $arFields;
	
	if($arFields["MODULE_ID"] == "iblock"){
		//unset($arFields["BODY"]);
		$db_props = CIBlockElement::GetProperty(4, $arFields["ITEM_ID"], array("sort" => "asc"), array("CODE" => "MANUFACTURER"));
		if($ar_props = $db_props->Fetch()) $arFields["TITLE"] .= ", " . $ar_props["VALUE_ENUM"];
	}
	
	return $arFields; 
}

function set_in_stok_products(){
	CModule::IncludeModule('iblock');
	$res = CIBlockElement::GetList([], ["IBLOCK_ID" => 4], ['ID']);
	while($ar_fields = $res->GetNext()){
		$arProduct = CCatalogProduct::GetByID($ar_fields['ID']);
		if($arProduct['QUANTITY'] > 0){
			CIBlockElement::SetPropertyValueCode($ar_fields['ID'], 'IN_STOK', 2118);
		}
		else{
			CIBlockElement::SetPropertyValueCode($ar_fields['ID'], 'IN_STOK', 2119);
		}
	}
	$res = CIBlockElement::GetList([], ["IBLOCK_ID" => 8], ['ID']);
	while($ar_fields = $res->GetNext()){
		$arProduct = CCatalogProduct::GetByID($ar_fields['ID']);
		if($arProduct['QUANTITY'] > 0){
			CIBlockElement::SetPropertyValueCode($ar_fields['ID'], 'IN_STOK', 2120);
		}
		else{
			CIBlockElement::SetPropertyValueCode($ar_fields['ID'], 'IN_STOK', 2121);
		}
	}
}


function random_number($length = 6){
	$arr = array('1', '2', '3', '4', '5', '6', '7', '8', '9', '0');
	$res = '';
	for($i = 0; $i < $length; $i++){
		$res .= $arr[random_int(0, count($arr) - 1)];
	}
	return $res;
}
function send_sms_old($param){
	include_once $_SERVER["DOCUMENT_ROOT"] . '/local/sms/sms.ru.php';
	$smsru = new SMSRU('99579990-1C0B-D51F-509A-D14334091A27');
	$data = new stdClass();
	$data->to = $param['to'];
	$data->text = $param['sms'];
	//$data->from = '';
	// $data->time = time() + 7*60*60; // Отложить отправку на 7 часов
	// $data->translit = 1; // Перевести все русские символы в латиницу (позволяет сэкономить на длине СМС)
	// $data->test = 1; // Позволяет выполнить запрос в тестовом режиме без реальной отправки сообщения
	// $data->partner_id = '1'; // Можно указать ваш ID партнера, если вы интегрируете код в чужую систему
	$data->ip = FVGetIP();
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
function send_sms($param){
	$apiKey  = 'S9RG4bJiRRKiap6WuQCGK3dx2l0tI0YVS5pQ1PCoh61iWXQvGmbn6Nb3lvbl';	// Профиль → «API и интеграции»
	$channel = 'digit';			// digit — цифровой номер, имя отправителя не нужно; char — буквенное имя
	$sender  = '';				// обязательно для channel = char (имя должно быть одобрено в кабинете)

	$result = array(
		'ok'    => false,
		'id'    => null,
		'error' => '',
	);

	$sms = array(
		'channel' => $channel,
		'phone'   => $param['to'],
		'text'    => $param['sms'],
	);
	if($channel == 'char'){
		$sms['sender'] = $sender;
	}
	// $sms['plannedAt'] = time() + 7*60*60; // отложить отправку на 7 часов

	$body = json_encode(array(
		'apiKey' => $apiKey,
		'sms'    => array($sms),
	), JSON_UNESCAPED_UNICODE);

	$curl = curl_init('https://new.smsgorod.ru/apiSms/create');
	curl_setopt_array($curl, array(
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_POST           => true,
		CURLOPT_POSTFIELDS     => $body,
		CURLOPT_HTTPHEADER     => array('Content-Type: application/json'),
		CURLOPT_CONNECTTIMEOUT => 5,
		CURLOPT_TIMEOUT        => 15,
	));
	$response = curl_exec($curl);
	$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
	$curlErr  = curl_error($curl);
	curl_close($curl);

	if($response === false){
		$result['error'] = 'cURL: ' . $curlErr;
		return $result;
	}

	// JSON приходит только при кодах 200 и 400 (и 429 при лимите аккаунта)
	$json = json_decode($response, true);
	if(!is_array($json)){
		$result['error'] = 'HTTP ' . $httpCode . ': ' . mb_substr(strip_tags($response), 0, 200);
		return $result;
	}

	if(($json['status'] ?? '') != 'success'){
		$result['error'] = $json['data']['message'] ?? ('HTTP ' . $httpCode);
		return $result;
	}

	$item = $json['data'][0] ?? array();
	if(empty($item['id'])){
		$result['error'] = 'Нет id сообщения в ответе';
		return $result;
	}

	$result['ok'] = true;
	$result['id'] = $item['id'];
	return $result;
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




// Sheer 16.12.2026: заявки с форм, брони (заказы) и обратная связь → Telegram «красников заявки» (источник шифром)
require_once __DIR__ . '/include/kw_tg.php';
\Bitrix\Main\EventManager::getInstance()->addEventHandler('sale', 'OnSaleOrderSaved', ['KwTg', 'onOrderSaved']);
AddEventHandler('main', 'OnBeforeEventAdd', ['KwTg', 'onMailEvent']);

// Push&Pull (pull.client + protobuf, ~450 КБ) гостям не нужен, а модуль грузил его всем в OnProlog.
// Его обработчик main/OnProlog снят 16.12.2026; здесь подключаем только вошедшим и в админке.
// Откат: RegisterModuleDependences('main', 'OnProlog', 'pull', 'CPullOptions', 'OnProlog', 100) и убрать блок.
AddEventHandler('main', 'OnProlog', function () {
	if ((defined('ADMIN_SECTION') && ADMIN_SECTION === true) || (is_object($GLOBALS['USER']) && $GLOBALS['USER']->IsAuthorized())) {
		if (\Bitrix\Main\Loader::includeModule('pull')) \CPullOptions::OnProlog();
	}
});

?>