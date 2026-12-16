<?php

if (!function_exists('AddEventHandler')) {
    return;
}

// Sheer 16.12.2026: источник заявки шифром (правило tg-zayavki-istochnik.md), перенос 1:1 из telegram-zayavki.
if (!class_exists('TZ_Source', false)) {
    require_once __DIR__ . '/tz_source.php';
}

AddEventHandler('main', 'OnBeforeEventAdd', array('GdMaxLeads', 'onBeforeEventAdd'));
AddEventHandler('main', 'OnProlog', array('GdMaxLeads', 'addSourceJs'));
// Только D7-регистрация: старый AddEventHandler отдаёт сюда сам заказ, а не Event, и заказы молча терялись.
\Bitrix\Main\EventManager::getInstance()->addEventHandler('sale', 'OnSaleOrderSaved', array('GdMaxLeads', 'onSaleOrderSaved'));

class GdMaxLeads
{
    /** OnProlog: cookie источника трафика (tz_src) на всех страницах сайта. */
    public static function addSourceJs()
    {
        if (!defined('ADMIN_SECTION')) {
            \Bitrix\Main\Page\Asset::getInstance()->addString('<script src="/local/js/source.js?v=1"></script>', true);
        }
    }

    public static function onBeforeEventAdd(&$event, &$lid, &$arFields)
    {
        try {
            if (!self::shouldSend($event)) {
                return;
            }
            $fields = is_array($arFields) ? $arFields : array();
            $text = self::formatMessage((string)$event, $fields);
            if ($text === '') {
                return;
            }
            self::send($text, (string)$event);
        } catch (Throwable $e) {
            // Ловим и Error: обработчик стоит перед письмом, падение сломало бы и почту.
            self::log('handler: ' . $e->getMessage());
        }
    }

    public static function sendProbe()
    {
        return self::send(
            "Проверка с сервера: обработчик заявок отвечает.",
            'probe'
        );
    }

    private static function shouldSend($event)
    {
        $event = (string)$event;
        if (strpos($event, 'FORM_FILLING_') === 0) {
            return true;
        }
        if (strpos($event, 'ASPRO_SEND_FORM_ADMIN_') === 0) {
            return true;
        }
        return false;
    }

    public static function onSaleOrderSaved($event)
    {
        try {
            if (!is_object($event) || !method_exists($event, 'getParameter')) {
                return;
            }
            // Заказы менеджеров из админки и обмен с 1С (/bitrix/admin/1c_exchange.php) — не заявки с сайта.
            $uri = isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '';
            if (defined('ADMIN_SECTION') || PHP_SAPI === 'cli' || strpos($uri, '/bitrix/admin/') === 0) {
                return;
            }
            $isNew = $event->getParameter('IS_NEW');
            if ($isNew !== true && $isNew !== 'Y' && $isNew !== 1) {
                return;
            }
            $order = $event->getParameter('ENTITY');
            if (!is_object($order)) {
                return;
            }
            $text = self::formatOrder($order);
            if ($text === '') {
                return;
            }
            self::send($text, 'SALE_ORDER_NEW');
        } catch (Throwable $e) {
            self::log('order: ' . $e->getMessage());
        }
    }

    private static function formatMessage($event, array $fields)
    {
        if (!empty($fields['RS_FORM_NAME'])) {
            $title = 'Заявка: ' . self::plain($fields['RS_FORM_NAME']);
        } elseif (!empty($fields['FORM_NAME'])) {
            $title = 'Заявка: ' . self::plain($fields['FORM_NAME']);
        } else {
            $title = 'Заявка с сайта';
        }

        $lines = array($title);

        $labels = array(
            'NAME' => 'Имя',
            'FIO' => 'Имя',
            'CLIENT_NAME' => 'Имя',
            'PHONE' => 'Телефон',
            'EMAIL' => 'Email',
            'EMAIL_BUYER' => 'Email',
            'MESSAGE' => 'Сообщение',
            'COMMENT' => 'Комментарий',
            'QUESTION' => 'Вопрос',
            'PRODUCT' => 'Товар',
            'PRODUCT_NAME' => 'Товар',
            'ORDER_LIST' => 'Состав',
            'ORDER_ITEMS' => 'Состав',
            'ORDER_PRICE' => 'Сумма',
            'ACCOUNT_NUMBER' => 'Номер заказа',
            'RS_ORDER_ID' => 'Заказ',
            'RS_DATE_CREATE' => 'Дата',
            'COMPANY' => 'Компания',
            'CITY' => 'Город',
        );
        $skip = array(
            'SITE_NAME' => true,
            'RS_FORM_ID' => true,
            'RS_FORM_NAME' => true,
            'RS_FORM_SID' => true,
            'RS_RESULT_ID' => true,
            'RS_USER_ID' => true,
            'RS_USER_EMAIL' => true,
            'RS_USER_NAME' => true,
            'RS_STAT_GUEST_ID' => true,
            'RS_STAT_SESSION_ID' => true,
            'ADMIN_RESULT_URL' => true,
            'SESSION_ID' => true,
            'USER_ID' => true,
            'FORM_NAME' => true,
            'PAGE_LINK' => true,
            'ORDER_PRICE2' => true,
            'DEFAULT_EMAIL_FROM' => true,
            'EMAIL_FROM' => true,
            'EMAIL_TO' => true,
            'LANGUAGE_ID' => true,
            'LID' => true,
            'SERVER_NAME' => true,
            'THEME' => true,
            'NEED_REGISTER' => true,
        );

        foreach ($fields as $code => $value) {
            $code = (string)$code;
            if (isset($skip[$code])) {
                continue;
            }
            $value = self::plain($value);
            if ($value === '') {
                continue;
            }
            $label = isset($labels[$code]) ? $labels[$code] : $code;
            $lines[] = $label . ': ' . $value;
        }

        return self::withTail($lines, isset($fields['PAGE_LINK']) ? self::plain($fields['PAGE_LINK']) : '');
    }

    private static function formatOrder($order)
    {
        $id = (int)$order->getId();
        // Аспро пишет «Быстрый заказ» в комментарий менеджера; запрос идёт через /ajax/oneclickbuy.php.
        $uri = isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '';
        $oneClick = strpos($uri, 'oneclickbuy') !== false
            || mb_stripos((string)$order->getField('COMMENTS'), 'Быстрый заказ') !== false;
        $lines = array(
            'Заявка: ' . ($oneClick ? 'купить в 1 клик' : 'заказ из корзины') . ', заказ #' . $id
                . ' на сумму ' . number_format((float)$order->getPrice(), 2, '.', ' ') . ' ' . $order->getCurrency(),
            'https://goroddverei34.ru/bitrix/admin/sale_order_view.php?ID=' . $id,
        );

        $wanted = array('FIO' => true, 'CONTACT_PERSON' => true, 'PHONE' => true, 'EMAIL' => true, 'COMPANY' => true);
        $extra = array();
        $collection = $order->getPropertyCollection();
        if ($collection) {
            foreach ($collection as $prop) {
                $code = (string)$prop->getField('CODE');
                $value = self::plain($prop->getValue());
                if ($value === '' || $code === 'LOCATION') {
                    continue;
                }
                $line = self::plain($prop->getField('NAME')) . ': ' . $value;
                if (isset($wanted[$code])) {
                    $lines[] = $line;
                } elseif (strlen($line) <= 180) {
                    $extra[] = $line;
                }
            }
        }
        foreach ($extra as $line) {
            $lines[] = $line;
        }

        $basket = $order->getBasket();
        if ($basket) {
            foreach ($basket->getBasketItems() as $item) {
                $lines[] = self::plain($item->getField('NAME'))
                    . ', ' . (float)$item->getQuantity()
                    . ' — ' . number_format((float)$item->getPrice(), 2, '.', ' ')
                    . ' ' . $item->getCurrency();
            }
        }

        $shipments = $order->getShipmentCollection();
        if ($shipments) {
            foreach ($shipments as $shipment) {
                if ($shipment->isSystem()) {
                    continue;
                }
                $lines[] = 'Доставка: ' . self::plain($shipment->getField('DELIVERY_NAME'))
                    . ' — ' . number_format((float)$shipment->getField('PRICE_DELIVERY'), 2, '.', ' ');
            }
        }

        $payments = $order->getPaymentCollection();
        if ($payments) {
            $names = array();
            foreach ($payments as $payment) {
                $name = self::plain($payment->getPaymentSystemName());
                if ($name !== '') {
                    $names[] = $name;
                }
            }
            if ($names) {
                $lines[] = 'Оплата: ' . implode(', ', $names);
            }
        }

        $comment = self::plain($order->getField('USER_DESCRIPTION'));
        if ($comment !== '') {
            $lines[] = 'Комментарий: ' . $comment;
        }

        return self::withTail($lines, '');
    }

    /**
     * Текст + «Страница» (без ?query) и «Номер заявки» шифром — в конце, обрезке не подлежат.
     * $page пустой — берём реферер запроса формы/заказа, если он с этого же сайта.
     */
    private static function withTail(array $lines, $page)
    {
        $host = preg_replace('/^www\./', '', isset($_SERVER['HTTP_HOST']) ? (string)$_SERVER['HTTP_HOST'] : '');
        $ref = isset($_SERVER['HTTP_REFERER']) ? (string)$_SERVER['HTTP_REFERER'] : '';
        if ($page === '' && $ref !== '' && preg_replace('/^www\./', '', (string)parse_url($ref, PHP_URL_HOST)) === $host) {
            $page = $ref;
        }
        $tail = array();
        if ($page !== '') {
            $tail[] = 'Страница: ' . TZ_Messages::page_url($page);
        }
        foreach (TZ_Source::lines() as $line) {
            $tail[] = strip_tags($line);
        }
        return mb_substr(implode("\n", $lines), 0, 3600) . "\n" . implode("\n", $tail);
    }

    private static function plain($value)
    {
        if (is_array($value)) {
            $parts = array();
            foreach ($value as $item) {
                $item = self::plain($item);
                if ($item !== '') {
                    $parts[] = $item;
                }
            }
            return implode(', ', $parts);
        }
        $value = html_entity_decode(strip_tags((string)$value), ENT_QUOTES, 'UTF-8');
        $value = trim(preg_replace("/[ \t]+/", ' ', $value));
        $value = preg_replace("/\n{3,}/", "\n\n", $value);
        return trim($value);
    }

    private static function send($text, $event)
    {
        $configFile = __DIR__ . '/max_leads_config.php';
        if (!is_file($configFile)) {
            self::log('missing config');
            return false;
        }
        $config = include $configFile;
        if (!is_array($config) || empty($config['token']) || empty($config['chat_id'])) {
            self::log('empty config');
            return false;
        }
        if (!function_exists('curl_init')) {
            self::log('curl missing');
            return false;
        }

        $url = rtrim($config['api_base'], '/') . '/messages?chat_id=' . rawurlencode((string)$config['chat_id']);
        $payload = json_encode(array('text' => $text), JSON_UNESCAPED_UNICODE);
        $ca = __DIR__ . '/certs/russian_trusted_root_ca.pem';

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Authorization: ' . $config['token'],
            'Accept: application/json',
            'Content-Type: application/json',
        ));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        if (is_file($ca)) {
            curl_setopt($ch, CURLOPT_CAINFO, $ca);
        }
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($body === false || $code < 200 || $code >= 300) {
            self::log('send failed event=' . $event . ' http=' . $code . ' err=' . $error);
            return false;
        }
        self::log('sent event=' . $event . ' http=' . $code);
        return true;
    }

    private static function log($message)
    {
        $dir = $_SERVER['DOCUMENT_ROOT'] . '/local/logs';
        if (!is_dir($dir)) {
            return;
        }
        @file_put_contents(
            $dir . '/max-leads.log',
            date('c') . ' ' . str_replace(array("\n", "\r"), ' ', $message) . "\n",
            FILE_APPEND
        );
    }
}
