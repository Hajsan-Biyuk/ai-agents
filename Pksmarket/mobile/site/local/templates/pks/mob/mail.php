<?php
/**
 * Письма заказов без почты. Битрикс не создаёт заказ без e-mail, поэтому mob.js подставляет <телефон>@noemail.pksmarket.ru.
 * Такого ящика нет: письмо о заказе отправляем сразу менеджеру, остальные письма «покупателю» не отправляем.
 * Подключён обработчиком main/OnBeforeEventAdd (tools/mail-handler.php).
 */
if (!class_exists('PksMobMail', false)) {
	class PksMobMail {
		public static function onBeforeEventAdd(&$event, &$lid, &$fields) {
			if (!is_array($fields) || !str_ends_with(strtolower(trim((string)($fields['EMAIL'] ?? ''))), '@noemail.pksmarket.ru')) return true;
			if ($event !== 'SALE_NEW_ORDER') return false;
			$fields['EMAIL'] = COption::GetOptionString('sale', 'order_email', 'sales@pksmarket.ru');
			return true;
		}
	}
}
