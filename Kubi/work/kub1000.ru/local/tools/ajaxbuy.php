<?php
define("NO_KEEP_STATISTIC", true); // Не собираем стату по действиям AJAX
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

if(isset($_REQUEST['action']) && !empty($_REQUEST['action'])){
	switch($_REQUEST['action']){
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
		case 'get-fancybox-card':
			echo get_fancybox_card($_REQUEST);
		break;
	}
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
	if($_FILES['file']){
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
	
	
	// if($reply['status'] == 'success'){
	// 	$form_title = $form_param['form-title'];
	// 	$form_name = $form_param['form-name'];
	// 	unset($form_param['action']);
	// 	unset($form_param['form-name']);
	// 	unset($form_param['form-title']);
		
	// 	if(!empty($filesId)){
	// 		\Bitrix\Main\Mail\Event::sendImmediate(array(
	// 			"EVENT_NAME" => "SEND_FORM",
	// 			"LID" => "s1",
	// 			"C_FIELDS" => array(
	// 				'EMAIL' => COption::GetOptionString("main", "email_from"),
	// 				'TITLE' => $form_title,
	// 				'FIELDS' => implode('<br> ', $form_param),
	// 			),
	// 			"FILE" => $filesId,
	// 		));
	// 		//CFile::Delete($filesId);
	// 	}
	// 	else{
	// 		\Bitrix\Main\Mail\Event::send(array(
	// 			"EVENT_NAME" => "SEND_FORM",
	// 			"LID" => "s1",
	// 			"C_FIELDS" => array(
	// 				'EMAIL' => COption::GetOptionString("main", "email_from"),
	// 				'TITLE' => $form_title,
	// 				'FIELDS' => implode('<br> ', $form_param),
	// 			)
	// 		));
	// 	}
	// }
	
	if($reply['status'] == 'success'){
		$form_title = $form_param['form-title'];
		$form_name = $form_param['form-name'];
		unset($form_param['action']);
		unset($form_param['form-name']);
		unset($form_param['form-title']);
		
		// Определяем список адресов электронной почты
		$email_addresses = array(
			'sales_cr@kub1000.ru', // вместо vorontsova@attikarus.ru (не работает), 22.12
			'info@attikarus.ru',
			'Web-Sheer@yandex.ru'        // Дополнительный адрес
		);
	
		if(!empty($filesId)){
			\Bitrix\Main\Mail\Event::sendImmediate(array(
				"EVENT_NAME" => "SEND_FORM",
				"LID" => "s1",
				"C_FIELDS" => array(
					'EMAIL' => implode(',', $email_addresses), // Отправляем на оба адреса
					'BCC' => implode(', ', $email_addresses), // скрытая копия шаблона SEND_FORM #90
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
				"C_FIELDS" => array(
					'EMAIL' => implode(',', $email_addresses), // Отправляем на оба адреса
					'BCC' => implode(', ', $email_addresses), // скрытая копия шаблона SEND_FORM #90
					'TITLE' => $form_title,
					'FIELDS' => implode('<br> ', $form_param),
				)
			));
		}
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
	$reply = false;
	if(CModule::IncludeModule("catalog")){
		$reply = Add2BasketByProductID((int)$param['product_id'], (int)$param['quantity']);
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