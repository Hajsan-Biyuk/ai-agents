<?php
define("NO_KEEP_STATISTIC", true);
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

//AddMessage2Log($_REQUEST);

if(isset($_REQUEST['action']) && !empty($_REQUEST['action'])){
	switch($_REQUEST['action']){
		case 'set-popular-product':
			SetPopularProduct();
			echo 'ok';
		break;
		case 'set-amount-props':
			SetAmountProps();
			echo 'ok';
		break;
		case 'set-valume-product':
			SetValumeProduct();
			echo 'ok';
		break;
		case 'set-empty-price':
			SetEmptyPrice();
			echo 'ok';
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
		case 'search-inn':
			header("Content-type: application/json; charset=utf-8");
			echo json_encode(GetCompanyINN($_REQUEST['inn']), JSON_UNESCAPED_UNICODE);
		break;
		case 'set-geolocation':
			$NearCity = GetNearCity($_REQUEST);
			if(!isset($_SESSION['FIRST_CITIES_SET'])){
				$_SESSION['CITIES_SLUG'] = $NearCity['CODE'];
				$_SESSION['FIRST_CITIES_SET'] = 'Y';
				echo 'Y';
			}
		break;
		case 'set-city':
			echo setCurrentCityFV($_REQUEST['city']);
		break;
		case 'send-form':
			header("Content-type: application/json; charset=utf-8");
			echo sendForm($_POST);
		break;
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
		case 'get-fancybox-card':
			echo get_fancybox_card($_REQUEST);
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
		case 'auth-phone':
			header("Content-type: application/json; charset=utf-8");
			echo auth_phone($_REQUEST);
		break;
		case 'confirmation-phone':
			header("Content-type: application/json; charset=utf-8");
			echo confirmation_phone($_REQUEST);
		break;
		case 'form-registration':
			header("Content-type: application/json; charset=utf-8");
			echo form_registration($_REQUEST);
		break;
		case 'form-registration-company':
			header("Content-type: application/json; charset=utf-8");
			echo form_registration_company($_REQUEST);
		break;
		case 'create-order':
			header("Content-type: application/json; charset=utf-8");
			echo create_order($_REQUEST);
		break;
		case 'buy-click':
			header("Content-type: application/json; charset=utf-8");
			echo buy_click($_REQUEST);
		break;
		case 'repeat-order':
			repeat_order($_REQUEST);
		break;
		case 'add-review':
			header("Content-type: application/json; charset=utf-8");
			echo add_review($_REQUEST);
		break;
		case 'review-open':
			header("Content-type: application/json; charset=utf-8");
			echo review_open($_REQUEST);
		break;
		case 'review-close':
			header("Content-type: application/json; charset=utf-8");
			echo review_close($_REQUEST);
		break;
		case 'review-delete':
			header("Content-type: application/json; charset=utf-8");
			echo review_delete($_REQUEST);
		break;
		case 'claer-basket':
			header("Content-type: application/json; charset=utf-8");
			echo claer_basket($_REQUEST);
		break;
	}
}

function claer_basket($param){
	CModule::IncludeModule("sale");
	$basket = \Bitrix\Sale\Basket::loadItemsForFUser(\Bitrix\Sale\Fuser::getId(), \Bitrix\Main\Context::getCurrent()->getSite());
	foreach($basket as $basketItem){
		$basketItem->delete();
	}
	$basket->save();
	return json_encode([], JSON_UNESCAPED_UNICODE);
}

function review_open($param){
	global $APPLICATION, $USER;
	CModule::IncludeModule("blog");
	if($USER->IsAdmin()){
		CBlogComment::Update($param['comment_id'], ["PUBLISH_STATUS" => BLOG_PUBLISH_STATUS_PUBLISH]);
	}
	return json_encode([], JSON_UNESCAPED_UNICODE);
}

function review_close($param){
	global $APPLICATION, $USER;
	CModule::IncludeModule("blog");
	if($USER->IsAdmin()){
		CBlogComment::Update($param['comment_id'], ["PUBLISH_STATUS" => BLOG_PUBLISH_STATUS_READY]);
	}
	return json_encode([], JSON_UNESCAPED_UNICODE);
}

function review_delete($param){
	global $APPLICATION, $USER;
	CModule::IncludeModule("blog");
	if($USER->IsAdmin()){
		CBlogComment::Delete($param['comment_id']);
	}
	return json_encode([], JSON_UNESCAPED_UNICODE);
}

function add_review($param){
	global $APPLICATION, $USER;
	CModule::IncludeModule("iblock");
	CModule::IncludeModule("blog");
	
	$UserIP = CBlogUser::GetUserIP();
	
	$reply = [
		'status' => 'error',//success
		'msg' => '',
	];
	
	$res = CIBlockElement::GetByID($param['PRODUCT_ID']);
	if($arElem = $res->GetNext()){
		$res = CIBlockElement::GetProperty(CATALOG, $arElem['ID'], ["sort" => "asc"], ["CODE" => "BLOG_POST_ID"]);
		if($arBLOG_POST_ID = $res->GetNext()){
			if(is_null($arBLOG_POST_ID['VALUE'])){
				$arFields = array(
					"TITLE" => $arElem['NAME'],
					"DETAIL_TEXT" => $arElem['NAME'],
					"BLOG_ID" => 1,
					"AUTHOR_ID" => 1,
					"PUBLISH_STATUS" => BLOG_PUBLISH_STATUS_PUBLISH,
					"ENABLE_TRACKBACK" => 'N',
					"ENABLE_COMMENTS" => 'Y',
					"CATEGORY_ID" => 1,
				);
				$BLOG_POST_ID = CBlogPost::Add($arFields);
				if(IntVal($BLOG_POST_ID) > 0){
					CBlogPostCategory::Add(Array("BLOG_ID" => 1, "POST_ID" => $BLOG_POST_ID, "CATEGORY_ID" => 1));	
					CIBlockElement::SetPropertyValueCode($arElem['ID'], 'BLOG_POST_ID', $BLOG_POST_ID);
				}
				else{
					if($ex = $APPLICATION->GetException()) $reply['msg'] = $ex->GetString();
				}
			}
			else{
				$BLOG_POST_ID = $arBLOG_POST_ID['VALUE'];
			}
			
			if(IntVal($BLOG_POST_ID) > 0){
				$arFields = array(
					"TITLE" => 'Отзывы на товары',
					"BLOG_ID" => 1,
					"POST_ID" => $BLOG_POST_ID,
					"DATE_CREATE" => ConvertTimeStamp(false, "FULL"),
					"POST_TEXT" => $param['U_MSG'],
					"AUTHOR_IP" => $UserIP[0],
					"AUTHOR_IP1" => $UserIP[1],
					"PUBLISH_STATUS" => BLOG_PUBLISH_STATUS_READY,
				);
				
				if($USER->IsAdmin()){
					if(!empty($param['COMMENTS_ID'])) $arFields['PARENT_ID'] = $param['COMMENTS_ID'];
					$arFields['PUBLISH_STATUS'] = BLOG_PUBLISH_STATUS_PUBLISH;
				}
				
				if($USER->IsAuthorized()){
					$arFields['AUTHOR_ID'] = $USER->GetID();
				}
				else{
					$arFields['AUTHOR_NAME'] = $param['U_NAME'];
					$arFields['AUTHOR_EMAIL'] = $param['U_EMAIL'];
				}
				
				$COMMENT_ID = CBlogComment::Add($arFields);
				if(IntVal($COMMENT_ID)>0){
					$reply['status'] = "success";
					$reply['msg'] = "Новый комментарий {$COMMENT_ID} добавлен.";
				}
				else{
					if($ex = $APPLICATION->GetException()) $reply['msg'] = $ex->GetString();
				}
			}
		}
	}
	return json_encode($reply, JSON_UNESCAPED_UNICODE);
}

function repeat_order($param){
	CModule::IncludeModule("sale");
	$order = \Bitrix\Sale\Order::load($param['order_id']);
	$basketOrder = $order->getBasket();
	$basket = \Bitrix\Sale\Basket::loadItemsForFUser(\Bitrix\Sale\Fuser::getId(), SITE_ID);
	foreach($basketOrder as $basketOrderItem){
		if($item = $basket->getExistsItem('catalog', $basketOrderItem->getProductId())){
			$item->setFields(['QUANTITY' => ($item->getQuantity() + $basketOrderItem->getQuantity())]);
		}
		else{
			$item = $basket->createItem('catalog', $basketOrderItem->getProductId());
			$item->setFields(['PRODUCT_ID' => $basketOrderItem->getProductId(), 'NAME' => $basketOrderItem->getField('NAME'), 'QUANTITY' => $basketOrderItem->getQuantity(), 'CURRENCY' => 'RUB', 'LID' => SITE_ID, 'PRODUCT_PROVIDER_CLASS' => 'CCatalogProductProvider']);
		}
	}
	$basket->save();
}

function buy_click($param){
	global $USER;
	
	\Bitrix\Main\Loader::includeModule("catalog");
	\Bitrix\Main\Loader::includeModule("sale");
	
	$reply = array(
		'status' => 'error',
		'msg' => 'Ошибка',
		'filds' => [],
	);
	$currency = \Bitrix\Currency\CurrencyManager::getBaseCurrency();
	
	if(!empty($param['usr-inn'])){
		if(strlen($param['usr-inn']) == 10 || strlen($param['usr-inn']) == 12){}
		else{
			$reply['msg'] = 'Неверный ИНН компании';
			return json_encode($reply, JSON_UNESCAPED_UNICODE);
		}
	}
	else{
		$reply['msg'] = 'Укажите ИНН компании';
		return json_encode($reply, JSON_UNESCAPED_UNICODE);
	}
	
	if(empty((int)$param["product_id"])){
		$reply = array(
			'status' => 'error',
			'filds' => [],
			'msg' => 'Ваша корзина пуста',
		);
	}
	else{
		$order_user_id = 456;
		
		if($order = \Bitrix\Sale\Order::create(SITE_ID, $order_user_id, $currency)){
			
			$order->setPersonTypeId(2);
			
			$basket = \Bitrix\Sale\Basket::loadItemsForFUser(\Bitrix\Sale\Fuser::getId(), SITE_ID);
			$basketItems = $basket->getBasketItems();
			$old_basket = [];
			foreach($basketItems as $basketItem){
				$old_basket[$basketItem->getProductId()] = $basketItem->getQuantity();
				$basketItem->delete();
				$basket->save();
			}
			$item = $basket->createItem('catalog', (int)$param["product_id"]);
			$item->setFields(['PRODUCT_ID' => (int)$param["product_id"], 'NAME' => $param["product"], 'QUANTITY' => 1, 'CURRENCY' => 'RUB', 'LID' => SITE_ID, 'PRODUCT_PROVIDER_CLASS' => 'CCatalogProductProvider']);
			$basket->save();
			
			$basket = \Bitrix\Sale\Basket::loadItemsForFUser(\Bitrix\Sale\Fuser::getId(), SITE_ID);
			$availableBasket = $basket->getOrderableItems();
			$order->setBasket($availableBasket);
			
			
			$shipmentCollection = $order->getShipmentCollection();
			$shipment = $shipmentCollection->createItem();
			$service = Bitrix\Sale\Delivery\Services\Manager::getById(3);
			
			$shipment->setField('CURRENCY', 'RUB');
			
			$shipment->setFields(['DELIVERY_ID' => $service['ID'], 'DELIVERY_NAME' => $service['NAME'], 'CURRENCY' => 'RUB']);
			$shipmentItemCollection = $shipment->getShipmentItemCollection();
			foreach($availableBasket as $basketItem) {
				$item = $shipmentItemCollection->createItem($basketItem);
				$item->setQuantity($basketItem->getQuantity());
			}
			
			$paymentCollection = $order->getPaymentCollection();
			$payment = $paymentCollection->createItem();
			$paySystemService = Bitrix\Sale\PaySystem\Manager::getObjectById(2);
			$payment->setFields(array(
				'PAY_SYSTEM_ID' => $paySystemService->getField("PAY_SYSTEM_ID"),
				'PAY_SYSTEM_NAME' => $paySystemService->getField("NAME"),
				'SUM'=> $order->getPrice(),
			));
			
			$propertyCollection = $order->getPropertyCollection();
			$propertyCodeToId = array();
			
			foreach($propertyCollection as $propertyValue) $propertyCodeToId[$propertyValue->getField('CODE')] = $propertyValue->getField('ORDER_PROPS_ID');
			
			$propertyValue = $propertyCollection->getItemByOrderPropertyId($propertyCodeToId['COMPANY']);
			$propertyValue->setValue($param["uname"]);
			
			$propertyValue = $propertyCollection->getItemByOrderPropertyId($propertyCodeToId['EMAIL']);
			$propertyValue->setValue($param["email"]);
			
			$propertyValue = $propertyCollection->getItemByOrderPropertyId($propertyCodeToId['PHONE']);
			$propertyValue->setValue($param['phone']);
			
			if(!empty($param['usr-inn'])){
				$propertyValue = $propertyCollection->getItemByOrderPropertyId($propertyCodeToId['INN']);
				$propertyValue->setValue($param['usr-inn']);
			}

			// if(!empty($param['usr-kpp'])){
				// $propertyValue = $propertyCollection->getItemByOrderPropertyId($propertyCodeToId['KPP']);
				// $propertyValue->setValue($param['usr-kpp']);
			// }
			
			$ADDRESS = [];
			$ADDRESS[] = 'ФИО: ' . $param["uname"];
			$ADDRESS[] = 'тел.: ' . $param['phone'];
			$ADDRESS[] = 'e-mail: ' . $param["email"];
			$ADDRESS[] = 'ИНН: ' . $param["usr-inn"];
			
			if(!empty($ADDRESS)){
				$propertyValue = $propertyCollection->getItemByOrderPropertyId($propertyCodeToId['ADDRESS']);
				$propertyValue->setValue('Быстрый заказ: ' . implode('; ', $ADDRESS));
			}

			$order->doFinalAction(true);
			$result = $order->save();
			if($result->isSuccess()){
				$orderID = $order->getId();
				$accountNumber = $order->getField('ACCOUNT_NUMBER');
				$reply = array(
					'status' => 'success',
					'msg' => 'Заказ создан',
					'accountNumber' => $accountNumber,
					'filds' => [],
				);
				
				foreach($old_basket as $product_id => $quantity){
					Add2BasketByProductID($product_id, $quantity);
				}
			}
			else{
				$reply = array(
					'reload' => 'Y',
					'status' => 'error',
					'msg' => "Ошибка создания заказа: " . implode(", ",$result->getErrorMessages()),
					'filds' => [],
				);
			}
		}
	}
	return json_encode($reply);
}    

function create_order($param){
	global $USER;
	
	\Bitrix\Main\Loader::includeModule("catalog");
	\Bitrix\Main\Loader::includeModule("sale");
	
	$reply = array(
		'status' => 'error',
		'msg' => 'Ошибка',
		'filds' => [],
	);
	$currency = \Bitrix\Currency\CurrencyManager::getBaseCurrency();
	$basket = \Bitrix\Sale\Basket::loadItemsForFUser(\Bitrix\Sale\Fuser::getId(), SITE_ID);
	$availableBasket = $basket->getOrderableItems();
	
	if(count($availableBasket) <= 0){
		$reply = array(
			'status' => 'error',
			'filds' => [],
			'msg' => 'Ваша корзина пуста',
		);
	}
	else{
		if(!$USER->isAuthorized()){
			$reply = array(
				'status' => 'error',
				'filds' => [],
				'msg' => 'Ошибка авторизации',
			);
			return json_encode($reply);
		}
		else{
			$order_user_id = $USER->GetID();
			$arUser = CUser::GetByID($USER->GetId())->Fetch();
			$phone_form = strip_tags(trim($arUser['WORK_PHONE']));
			$phone_form = preg_replace("/[^0-9]/", '', $phone_form);
			$phone_form = preg_replace('/^8/', '7', $phone_form);
			$rsUsers = CUser::GetList(($by="id"), ($order="desc"), ["!ID" => $arUser['ID']], ["SELECT" => ["UF_*"]]);
			while($arUserAdded = $rsUsers->Fetch()){
				$phone = strip_tags(trim($arUserAdded['WORK_PHONE']));
				$phone = preg_replace("/[^0-9]/", '', $phone);
				$phone = preg_replace('/^8/', '7', $phone);
				if(!empty($phone) && strlen($phone) == 11 && !empty($phone_form) && strlen($phone_form) == 11){
					if($phone == $phone_form){
						if($arUserAdded['ID'] == (int)$param['company_id']) $order_user_id = (int)$param['company_id'];
					}
				}
			}
		}
		if($order = \Bitrix\Sale\Order::create(SITE_ID, $order_user_id, $currency)){
			
			$arUser = CUser::GetByID($order_user_id)->Fetch();
			
			$order->setPersonTypeId(2);
			
			$basket = \Bitrix\Sale\Basket::loadItemsForFUser(\Bitrix\Sale\Fuser::getId(), SITE_ID);
			$availableBasket = $basket->getOrderableItems();
			$order->setBasket($availableBasket);
			
			$shipmentCollection = $order->getShipmentCollection();
			$shipment = $shipmentCollection->createItem();
			$service = Bitrix\Sale\Delivery\Services\Manager::getById($param['delivery_id']);
			
			$shipment->setField('CURRENCY', 'RUB');
			
			$shipment->setFields(['DELIVERY_ID' => $service['ID'], 'DELIVERY_NAME' => $service['NAME'], 'CURRENCY' => 'RUB']);
			$shipmentItemCollection = $shipment->getShipmentItemCollection();
			foreach($availableBasket as $basketItem) {
				$item = $shipmentItemCollection->createItem($basketItem);
				$item->setQuantity($basketItem->getQuantity());
			}
			
			$paymentCollection = $order->getPaymentCollection();
			$payment = $paymentCollection->createItem();
			$paySystemService = Bitrix\Sale\PaySystem\Manager::getObjectById(2);
			$payment->setFields(array(
				'PAY_SYSTEM_ID' => $paySystemService->getField("PAY_SYSTEM_ID"),
				'PAY_SYSTEM_NAME' => $paySystemService->getField("NAME"),
				'SUM'=> $order->getPrice(),
			));
			
			$propertyCollection = $order->getPropertyCollection();
			$propertyCodeToId = array();
			
			foreach($propertyCollection as $propertyValue) $propertyCodeToId[$propertyValue->getField('CODE')] = $propertyValue->getField('ORDER_PROPS_ID');
			
			$propertyValue = $propertyCollection->getItemByOrderPropertyId($propertyCodeToId['COMPANY']);
			$propertyValue->setValue($arUser['NAME'] . ' ' . $arUser['LAST_NAME']);
			
			$propertyValue = $propertyCollection->getItemByOrderPropertyId($propertyCodeToId['EMAIL']);
			$propertyValue->setValue($arUser['EMAIL']);
			
			$propertyValue = $propertyCollection->getItemByOrderPropertyId($propertyCodeToId['PHONE']);
			$propertyValue->setValue($arUser['WORK_PHONE']);
			
			if(!empty($arUser['UF_INN'])){
				$propertyValue = $propertyCollection->getItemByOrderPropertyId($propertyCodeToId['INN']);
				$propertyValue->setValue($arUser['UF_INN']);
			}
			
			if(!empty($arUser['UF_KPP']) && !is_null($arUser['UF_KPP']) && $arUser['UF_KPP']){
				$propertyValue = $propertyCollection->getItemByOrderPropertyId($propertyCodeToId['KPP']);
				$propertyValue->setValue($arUser['UF_KPP']);
			}
			
			$ADDRESS = [];
			$ADDRESS[] = 'ФИО: ' . $arUser['NAME'] . ' ' . $arUser['LAST_NAME'];
			$ADDRESS[] = 'тел.: ' . $arUser['WORK_PHONE'];
			$ADDRESS[] = 'e-mail: ' . $arUser['EMAIL'];
			$ADDRESS[] = 'способ получения: ' . $service['NAME'];
			if($param['delivery_id'] == 3) $ADDRESS[] = 'склад: ' . $param['store'];
			if($param['delivery_id'] == 2){
				
				if($param['delivery_type'] == 'Деловые Линии'){
					$propertyValue = $propertyCollection->getItemByOrderPropertyId($propertyCodeToId['SUPPLIER']);
					$propertyValue->setValue('069f6cbe-937b-11e5-93fa-10bf48d6a0b7');
				}
				elseif($param['delivery_type'] == 'Байкал-Сервис'){
					$propertyValue = $propertyCollection->getItemByOrderPropertyId($propertyCodeToId['SUPPLIER']);
					$propertyValue->setValue('9acbc42f-2304-11ef-9be7-b7b0d3b24124');
				}
				$ADDRESS[] = 'ТП: ' . $param['delivery_type'] .' '. $param['delivery_prop'];
				
			}
			if(!empty($param['comments'])) $ADDRESS[] = 'комментарий: ' . $param['comments'];
			
			if(!empty($ADDRESS)){
				$propertyValue = $propertyCollection->getItemByOrderPropertyId($propertyCodeToId['ADDRESS']);
				$propertyValue->setValue(implode('; ', $ADDRESS));
			}
			
			$order->setField('USER_DESCRIPTION', $param['comments']);
			
			$order->doFinalAction(true);
			$result = $order->save();
			if($result->isSuccess()){
				$orderID = $order->getId();
				$accountNumber = $order->getField('ACCOUNT_NUMBER');
				$reply = array(
					'status' => 'success',
					'msg' => 'Заказ создан',
					'accountNumber' => $accountNumber,
					'filds' => [],
				);
			}
			else{
				$reply = array(
					'reload' => 'Y',
					'status' => 'error',
					'msg' => "Ошибка создания заказа: " . implode(", ",$result->getErrorMessages()),
					'filds' => [],
				);
			}
		}
	}
	return json_encode($reply);
}

function form_registration_company($param){
	global $USER;
	$reply = [
		'status' => 'error',//success
		'fields' => [],
		'msg' => '',
	];
	
	if($USER->GetID() > 0){
		$arUser = CUser::GetByID($USER->GetID())->Fetch();
		
		$U_PASSWORD = randString(7);
		$_SESSION['U_PASSWORD'] = $U_PASSWORD;
		
		$phone = strip_tags(trim($arUser['WORK_PHONE']));
		$phone = preg_replace("/[^0-9]/", '', $phone);
		$phone = preg_replace('/^8/', '7', $phone);
		
		if(!empty($param['usr-inn'])){
			if(strlen($param['usr-inn']) == 10){
				if(empty($param['usr-kpp'])){
					$reply['msg'] = 'Укажите КПП компании';
					return json_encode($reply, JSON_UNESCAPED_UNICODE);
				}
				if(strlen($param['usr-kpp']) == 9){}
				else{
					$reply['msg'] = 'Неверный КПП';
					return json_encode($reply, JSON_UNESCAPED_UNICODE);
				}
			}
		}
		else{
			$reply['msg'] = 'Укажите ИНН компании';
			return json_encode($reply, JSON_UNESCAPED_UNICODE);
		}
		
		$arFIO = explode(' ', $param['usr-name']);
		$arFields = Array(
			"NAME"              => $param['usr-name'],//(isset($arFIO[1]) ? $arFIO[1] : $arFIO[0]),
			"EMAIL"             => $param['usr-mail'],
			"LOGIN"             => $param['usr-inn'] . (!empty($param['usr-kpp']) ? '/'.$param['usr-kpp'] : '') . (!empty($phone) ? '/'.$phone : ''),
			"WORK_PHONE"		=> $phone,
			"ACTIVE"            => "Y",
			"GROUP_ID"          => array(2, 6),
			"PASSWORD"          => $U_PASSWORD,
			"CONFIRM_PASSWORD"  => $U_PASSWORD,
			"UF_INN"			=> $param['usr-inn'],
			"UF_KPP"			=> $param['usr-kpp'],
		);
		//if(isset($arFIO[0]) && isset($arFIO[1])) $arFields["LAST_NAME"] = $arFIO[0];
		//if(isset($arFIO[2])) $arFields["SECOND_NAME"] = $arFIO[2];
		$obUser = new CUser;
		$order_user_id = $obUser->Add($arFields);
		if(intval($order_user_id) > 0){
			CUser::SendUserInfo($order_user_id, SITE_ID, "Вы зарегистрировались на сайте!");
			sendForm($param);
			$reply['status'] = 'success';
			$reply['confirm'] = 'Y';
		}
		else{
			$reply['msg'] = $obUser->LAST_ERROR;
		}
	}
	
	return json_encode($reply, JSON_UNESCAPED_UNICODE);
}

function form_registration($param){
	global $USER;
	$reply = [
		'status' => 'error',//success
		'fields' => [],
		'msg' => '',
	];
	if(isset($param['usr-code']) && !empty($param['usr-code'])){
		if($param['usr-code'] == $_SESSION['UF_SMS_CODE']){
			
			$U_PASSWORD = randString(7);
			$_SESSION['U_PASSWORD'] = $U_PASSWORD;
			
			$phone_form = strip_tags(trim($param['usr-tel']));
			$phone_form = preg_replace("/[^0-9]/", '', $phone_form);
			$phone_form = preg_replace('/^8/', '7', $phone_form);
			
			$rsUsers = CUser::GetList(($by="id"), ($order="desc"), [], ["SELECT" => ["UF_*"]]);
			while($arUser = $rsUsers->Fetch()){
				$phone = strip_tags(trim($arUser['WORK_PHONE']));
				$phone = preg_replace("/[^0-9]/", '', $phone);
				$phone = preg_replace('/^8/', '7', $phone);
				if(!empty($phone) && strlen($phone) == 11 && !empty($phone_form) && strlen($phone_form) == 11){
					if($phone == $phone_form){
						$reply['msg'] = 'Пользователь с данным номером уже зарегистрирован на сайте.';
						return json_encode($reply, JSON_UNESCAPED_UNICODE);
					}
				}
			}
			
			if(!empty($param['usr-inn'])){
				if(strlen($param['usr-inn']) == 10){
					if(empty($param['usr-kpp'])){
						$reply['msg'] = 'Укажите КПП компании';
						return json_encode($reply, JSON_UNESCAPED_UNICODE);
					}
					if(strlen($param['usr-kpp']) == 9){}
					else{
						$reply['msg'] = 'Неверный КПП';
						return json_encode($reply, JSON_UNESCAPED_UNICODE);
					}
				}
			}
			else{
				$reply['msg'] = 'Укажите ИНН компании';
				return json_encode($reply, JSON_UNESCAPED_UNICODE);
			}
			
			//$arFIO = explode(' ', $param['usr-name']);
			$arFields = Array(
				"NAME"              => $param['usr-name'],//(isset($arFIO[1]) ? $arFIO[1] : $arFIO[0]),
				"EMAIL"             => $param['usr-mail'],
				"LOGIN"             => $param['usr-inn'] . (!empty($param['usr-kpp']) ? '/'.$param['usr-kpp'] : '') . (!empty($phone_form) ? '/'.$phone_form : ''),
				"WORK_PHONE"		=> $phone_form,
				"ACTIVE"            => "Y",
				"GROUP_ID"          => array(2, 6),
				"PASSWORD"          => $U_PASSWORD,
				"CONFIRM_PASSWORD"  => $U_PASSWORD,
				"UF_INN"			=> $param['usr-inn'],
				"UF_KPP"			=> $param['usr-kpp'],
			);
			//if(isset($arFIO[0]) && isset($arFIO[1])) $arFields["LAST_NAME"] = $arFIO[0];
			//if(isset($arFIO[2])) $arFields["SECOND_NAME"] = $arFIO[2];
			$obUser = new CUser;
			$order_user_id = $obUser->Add($arFields);
			if(intval($order_user_id) > 0){
				CUser::SendUserInfo($order_user_id, SITE_ID, "Вы зарегистрировались на сайте!");
				$USER->Authorize($order_user_id);
				sendForm($param);
				$reply['status'] = 'success';
				$reply['confirm'] = 'Y';
			}
			else{
				$reply['msg'] = $obUser->LAST_ERROR;
			}
		}
		else{
			$reply['msg'] = 'Неверный код';
		}
	}
	else{
		$phone_form = strip_tags(trim($param['usr-tel']));
		$phone_form = preg_replace("/[^0-9]/", '', $phone_form);
		$phone_form = preg_replace('/^8/', '7', $phone_form);
		if(!empty($phone_form) && strlen($phone_form) == 11){
			if(strtotime($_SESSION['UF_SMS_CODE_TIME']) < strtotime('-2 minutes')){
				$SMS_CODE = random_number(5);
				$_SESSION['UF_SMS_CODE'] = $SMS_CODE;
				$_SESSION['UF_SMS_CODE_TIME'] = date('d.m.Y H:i:s');
				send_sms(['to' => $phone_form, 'sms' => 'Одноразовый пароль: ' . $SMS_CODE]);
				$reply['telefon'] = $phone_form;
				$reply['status'] = 'success';
				$reply['msg'] = 'Одноразовый пароль отправлен';// . (strtotime('0 minutes') - strtotime($_SESSION['UF_SMS_CODE_TIME'])) . ' сек.';
			}
			else{
				$reply['msg'] = 'Одноразовый пароль отправлен';// . (strtotime('0 minutes') - strtotime($_SESSION['UF_SMS_CODE_TIME'])) . ' сек.';
			}
		}
		else{
			$reply['msg'] = 'Неверный телефон';
		}
	}
	return json_encode($reply, JSON_UNESCAPED_UNICODE);
}

function confirmation_phone($param){
	global $USER;
	$reply = [
		'status' => 'error',//success
		'fields' => [],
		'msg' => 'Пройдите регистрацию, чтобы продолжить.',
	];
	$rsUsers = CUser::GetList(($by="id"), ($order="desc"), [], ["SELECT" => ["UF_*"]]);
	while($arUser = $rsUsers->Fetch()){
		$phone = strip_tags(trim($arUser['WORK_PHONE']));
		$phone = preg_replace("/[^0-9]/", '', $phone);
		$phone = preg_replace('/^8/', '7', $phone);
		
		$phone_form = strip_tags(trim($param['PHONE']));
		$phone_form = preg_replace("/[^0-9]/", '', $phone_form);
		$phone_form = preg_replace('/^8/', '7', $phone_form);
		if(!empty($phone) && strlen($phone) == 11 && !empty($phone_form) && strlen($phone_form) == 11){
			if($phone == $phone_form){
				if($arUser['UF_SMS_CODE'] == $param['SMS_CODE']){
					$USER->Authorize($arUser['ID']);
					$reply['status'] = 'success';
				}
				else{
					$reply['msg'] = 'Неверный код';
				}
			}
		}
	}
	return json_encode($reply, JSON_UNESCAPED_UNICODE);
}

function auth_phone($param){
	global $USER;
	$reply = [
		'status' => 'error',//success
		'fields' => [],
		'msg' => 'Пройдите регистрацию, чтобы продолжить.',
		'telefon' => '',
	];
	$rsUsers = CUser::GetList(($by="id"), ($order="asc"), [], ["SELECT" => ["UF_*"]]);
	while($arUser = $rsUsers->Fetch()){
		$phone = strip_tags(trim($arUser['WORK_PHONE']));
		$phone = preg_replace("/[^0-9]/", '', $phone);
		$phone = preg_replace('/^8/', '7', $phone);
		
		$phone_form = strip_tags(trim($param['PHONE']));
		$phone_form = preg_replace("/[^0-9]/", '', $phone_form);
		$phone_form = preg_replace('/^8/', '7', $phone_form);
		if(!empty($phone) && strlen($phone) == 11 && !empty($phone_form) && strlen($phone_form) == 11){
			if($phone == $phone_form){
				if(strtotime($arUser['UF_SMS_CODE_TIME']) < strtotime('-2 minutes')){
					$SMS_CODE = random_number(5);
					$obUser = new CUser;
					$obUser->Update($arUser['ID'], ['UF_SMS_CODE' => $SMS_CODE]);
					$arUser['UF_SMS_CODE_TIME'] = date('d.m.Y H:i:s');
					$obUser->Update($arUser['ID'], ['UF_SMS_CODE_TIME' => $arUser['UF_SMS_CODE_TIME']]);
					send_sms(['to' => $phone, 'sms' => 'Одноразовый пароль: ' . $SMS_CODE]);
					$reply['telefon'] = $phone;
					$reply['status'] = 'success';
					$reply['msg'] = 'Пароль отправлен, ' . (strtotime('-2 minutes') - strtotime($arUser['UF_SMS_CODE_TIME'])) . ' сек.';
				}
				else{
					$reply['telefon'] = $phone;
					$reply['status'] = 'success';
					$reply['msg'] = 'Пароль отправлен, ' . (strtotime('-2 minutes') - strtotime($arUser['UF_SMS_CODE_TIME'])) . ' сек.';
				}
				break;
			}
		}
	}
	return json_encode($reply, JSON_UNESCAPED_UNICODE);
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
		
		$form_param['USER_IP'] = FVGetIP();
		$form_param['DATE'] = date('Y-m-d H:i:s');
		$form_param['HTTP_REFERER'] = $_SERVER["HTTP_REFERER"];
		
		if(!empty($filesId)){
			\Bitrix\Main\Mail\Event::sendImmediate(array(
				"EVENT_NAME" => "SEND_FORM",
				"LID" => "s1",
				"LANGUAGE_ID" => "ru",
				"C_FIELDS" => array(
					'EMAIL' => COption::GetOptionString("main", "email_from"),
					'TITLE' => $form_title,
					'FIELDS' => implode('<br> ', $form_param),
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
					'FIELDS' => implode('<br> ', $form_param),
				)
			));
		}
		
		// Sheer 11.12.2026: копия заявки в Telegram «Заявки/ВЕККО CC» (/local/php_interface/include/micoola_tg.php)
		if (class_exists('MicoolaTg')) MicoolaTg::form($form_title, $param, count($filesId));
		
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
	}
	
	return json_encode($reply);
	
}
function add_followers($param){
	global $USER;
	if($USER->IsAuthorized()){
		$arUser = CUser::GetByID($USER->GetID())->Fetch();
		if(!is_array($arUser['UF_FAVORITE'])) $arUser['UF_FAVORITE'] = [];
		$followers = $arUser['UF_FAVORITE'];
		$followers[] = (int)$param['product_id'];
		array_unique($followers);
		$obUser = new CUser;
		$obUser->Update($arUser['ID'], ["UF_FAVORITE" => $followers]);
		
		set_followers();
		return count($followers);
	}
	else{
		$followers = $_SESSION['followers'];
		$followers[] = (int)$param['product_id'];
		array_unique($followers);
		$_SESSION['followers'] = $followers;
		
		set_followers();
		return count($_SESSION['followers']);
	}
}
function delete_followers($param){
	global $USER;
	if($USER->IsAuthorized()){
		$followers = array();
		$arUser = CUser::GetByID($USER->GetID())->Fetch();
		if(!is_array($arUser['UF_FAVORITE'])) $arUser['UF_FAVORITE'] = [];
		foreach($arUser['UF_FAVORITE'] as $elem){
			if($elem <> (int)$param['product_id']) $followers[] = $elem;
		}
		$obUser = new CUser;
		$obUser->Update($arUser['ID'], ["UF_FAVORITE" => $followers]);
		
		set_followers();
		return count($followers);
	}
	else{
		$followers = array();
		if(!isset($_SESSION['followers']) || !is_array($_SESSION['followers'])) $_SESSION['followers'] = array();
		foreach($_SESSION['followers'] as $elem){
			if($elem <> (int)$param['product_id']) $followers[] = $elem;
		}
		$_SESSION['followers'] = $followers;
		
		set_followers();
		return count($_SESSION['followers']);
	}
}
function reset_followers(){
	global $USER;
	if($USER->IsAuthorized()){
		$arUser = CUser::GetByID($USER->GetID())->Fetch();
		$obUser = new CUser;
		$obUser->Update($arUser['ID'], ["UF_FAVORITE" => []]);
		
		set_followers();
		return count([]);
	}
	else{
		$_SESSION['followers'] = array();
		
		set_followers();
		return count($_SESSION['followers']);
	}
}

function buy_product($param){
	global $APPLICATION;
	CModule::IncludeModule("iblock");
	CModule::IncludeModule("catalog");
	$reply = [];
	//$arFields = CIBlockElement::GetByID((int)$param['product_id'])->GetNext();
	//$reply = Add2BasketByProductID((int)$param['product_id'], (int)$param['quantity'], ['NAME' => $arFields['PREVIEW_TEXT']], []);
	$addResult = Add2BasketByProductID((int)$param['product_id'], (int)$param['quantity']);
	if(!$addResult){
		$strError = '';
		if($ex = $APPLICATION->GetException()){
			$strError = $ex->GetString();
		}
		$reply = [
			'status' => 'error',
			'msg' => sprintf('Ошибка добавления товара %s в корзину: %s', $product_id, $strError),
		];
	}
	else{
		$reply = [
			'status' => 'success',
			'msg' => sprintf('Товар %s успешно добавлен в корзину', $product_id),
		];
	}
	return json_encode($reply);
}

function get_fancybox_card($param){
	global $APPLICATION;
	ob_start();
	$APPLICATION->IncludeComponent('bitrix:catalog.element', 'fancybox_card', [
		'IBLOCK_ID' => CATALOG,
		'PRICE_CODE' => ['BASE'],
		'ELEMENT_ID' => $param['product_id'],
		'HIDE_NOT_AVAILABLE' => 'N',
	], false);
	$reply = ob_get_contents();
	ob_end_clean();
	return $reply;
}

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/epilog_after.php");
?>