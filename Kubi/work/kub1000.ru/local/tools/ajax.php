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
	$uploads = [];
	if(!empty($_FILES['file']) && is_array($_FILES['file'])){
		if(isset($_FILES['file']['tmp_name']) && is_array($_FILES['file']['tmp_name'])){
			foreach($_FILES['file']['tmp_name'] as $i => $tmpName){
				$error = isset($_FILES['file']['error'][$i]) ? $_FILES['file']['error'][$i] : UPLOAD_ERR_NO_FILE;
				if($error === UPLOAD_ERR_OK && $tmpName !== ''){
					$uploads[] = array(
						'name' => $_FILES['file']['name'][$i],
						'type' => $_FILES['file']['type'][$i],
						'tmp_name' => $tmpName,
						'error' => UPLOAD_ERR_OK,
						'size' => $_FILES['file']['size'][$i],
					);
				}
			}
		}
		else{
			$error = isset($_FILES['file']['error']) ? $_FILES['file']['error'] : UPLOAD_ERR_NO_FILE;
			if($error === UPLOAD_ERR_OK && !empty($_FILES['file']['tmp_name'])){
				$uploads[] = $_FILES['file'];
			}
		}
		foreach($uploads as $file){
			$fileId = CFile::SaveFile($file, "mailatt");
			if($fileId){
				$filesId[] = $fileId;
			}
		}
	}
	
	
	if($reply['status'] == 'success'){
		$form_title = $form_param['form-title'];
		$form_name = $form_param['form-name'];
		unset($form_param['action']);
		unset($form_param['form-name']);
		unset($form_param['form-title']);
		
		$form_param['USER_IP'] = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '';
		$form_param['DATE'] = date('Y-m-d H:i:s');
		$form_param['HTTP_REFERER'] = isset($_SERVER['HTTP_REFERER']) ? (string)$_SERVER['HTTP_REFERER'] : '';

		$fieldLines = array();
		foreach($form_param as $fieldName => $fieldValue){
			if(is_array($fieldValue)){
				$fieldValue = implode(', ', $fieldValue);
			}
			$fieldLines[] = $fieldName . ': ' . $fieldValue;
		}
		$fieldsHtml = implode('<br> ', $fieldLines);
		
		if(!empty($filesId)){
			\Bitrix\Main\Mail\Event::sendImmediate(array(
				"EVENT_NAME" => "SEND_FORM",
				"LID" => "s1",
				"C_FIELDS" => array(
					'EMAIL' => COption::GetOptionString("main", "email_from"),
					'BCC' => 'sales_cr@kub1000.ru', // кому копия заявки (шаблон SEND_FORM «копия», To = #BCC#), 22.12
					'TITLE' => $form_title,
					'FIELDS' => $fieldsHtml,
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
					'EMAIL' => COption::GetOptionString("main", "email_from"),
					'BCC' => 'sales_cr@kub1000.ru', // кому копия заявки (шаблон SEND_FORM «копия», To = #BCC#), 22.12
					'TITLE' => $form_title,
					'FIELDS' => $fieldsHtml,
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