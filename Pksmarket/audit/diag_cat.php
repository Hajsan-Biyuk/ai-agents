<?php
// Аудит pksmarket.ru — каталог, цены по городам, почта, заказы, 1С. Только чтение.
use Bitrix\Main\Application;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Config\Configuration;

$c = Application::getConnection();
$q = function ($sql) use ($c) {
    try {
        return $c->query($sql)->fetchAll();
    } catch (\Throwable $e) {
        return "ERR " . $e->getMessage();
    }
};
$p = function ($title, $rows) {
    echo "\n== $title\n";
    if (is_string($rows)) {
        echo $rows . "\n";
        return;
    }
    foreach ($rows as $r) {
        echo implode(" | ", array_map(fn($v) => mb_substr((string) $v, 0, 140), $r)) . "\n";
    }
};
$root = rtrim($_SERVER["DOCUMENT_ROOT"], "/");

$p("PRICE TYPES (id | name | base | xml)", $q("SELECT ID, NAME, BASE, XML_ID FROM b_catalog_group"));
$p("PRODUCTS IB2 active: all | no detail pic | no preview pic | no any pic | no detail text | no code", $q("SELECT COUNT(*),
    SUM(DETAIL_PICTURE IS NULL), SUM(PREVIEW_PICTURE IS NULL), SUM(DETAIL_PICTURE IS NULL AND PREVIEW_PICTURE IS NULL),
    SUM(DETAIL_TEXT IS NULL OR LENGTH(TRIM(DETAIL_TEXT)) < 50), SUM(CODE IS NULL OR CODE='') FROM b_iblock_element WHERE IBLOCK_ID=2 AND ACTIVE='Y'"));
$p("PRICES active products per price type: type | with price>0 | zero/absent", $q("SELECT g.NAME,
    SUM(EXISTS(SELECT 1 FROM b_catalog_price p WHERE p.PRODUCT_ID=e.ID AND p.CATALOG_GROUP_ID=g.ID AND p.PRICE>0)),
    SUM(NOT EXISTS(SELECT 1 FROM b_catalog_price p WHERE p.PRODUCT_ID=e.ID AND p.CATALOG_GROUP_ID=g.ID AND p.PRICE>0))
    FROM b_iblock_element e CROSS JOIN b_catalog_group g WHERE e.IBLOCK_ID=2 AND e.ACTIVE='Y' GROUP BY g.ID"));
$p("QUANTITY active products: all | qty<=0 | available N | can buy zero", $q("SELECT COUNT(*), SUM(cp.QUANTITY<=0), SUM(cp.AVAILABLE='N'),
    SUM(cp.CAN_BUY_ZERO='Y') FROM b_iblock_element e JOIN b_catalog_product cp ON cp.ID=e.ID WHERE e.IBLOCK_ID=2 AND e.ACTIVE='Y'"));
$p("REGION hidden (region elem | products hidden)", $q("SELECT v.VALUE, COUNT(*) FROM b_iblock_element_property v
    JOIN b_iblock_property pr ON pr.ID=v.IBLOCK_PROPERTY_ID AND pr.CODE='REGION' JOIN b_iblock_element e ON e.ID=v.IBLOCK_ELEMENT_ID AND e.ACTIVE='Y'
    GROUP BY v.VALUE"));
$p("IB15 cities (id | name | active | code)", $q("SELECT ID, NAME, ACTIVE, CODE FROM b_iblock_element WHERE IBLOCK_ID=15 ORDER BY ACTIVE DESC, ID"));
$p("DUP names active", $q("SELECT NAME, COUNT(*) n FROM b_iblock_element WHERE IBLOCK_ID=2 AND ACTIVE='Y' GROUP BY NAME HAVING n>1 ORDER BY n DESC LIMIT 15"));
$p("DUP codes", $q("SELECT CODE, COUNT(*) n FROM b_iblock_element WHERE IBLOCK_ID=2 AND CODE<>'' GROUP BY CODE HAVING n>1 LIMIT 15"));
$p("CODES ending with '-' (elements | sections)", $q("SELECT (SELECT COUNT(*) FROM b_iblock_element WHERE IBLOCK_ID=2 AND CODE LIKE '%-'),
    (SELECT COUNT(*) FROM b_iblock_section WHERE IBLOCK_ID=2 AND CODE LIKE '%-')"));
$p("SECTIONS IB2: all | active | active without active products (incl. subsections) | no description | no picture", $q("SELECT COUNT(*), SUM(s.ACTIVE='Y'),
    SUM(s.ACTIVE='Y' AND NOT EXISTS(SELECT 1 FROM b_iblock_section s2 JOIN b_iblock_section_element se ON se.IBLOCK_SECTION_ID=s2.ID
      JOIN b_iblock_element e ON e.ID=se.IBLOCK_ELEMENT_ID AND e.ACTIVE='Y'
      WHERE s2.IBLOCK_ID=2 AND s2.LEFT_MARGIN>=s.LEFT_MARGIN AND s2.RIGHT_MARGIN<=s.RIGHT_MARGIN)),
    SUM(s.ACTIVE='Y' AND (s.DESCRIPTION IS NULL OR LENGTH(s.DESCRIPTION)<50)), SUM(s.ACTIVE='Y' AND s.PICTURE IS NULL)
    FROM b_iblock_section s WHERE s.IBLOCK_ID=2"));
$p("EMPTY active sections (id | depth | name | code)", $q("SELECT s.ID, s.DEPTH_LEVEL, s.NAME, s.CODE FROM b_iblock_section s WHERE s.IBLOCK_ID=2 AND s.ACTIVE='Y'
    AND NOT EXISTS(SELECT 1 FROM b_iblock_section s2 JOIN b_iblock_section_element se ON se.IBLOCK_SECTION_ID=s2.ID
      JOIN b_iblock_element e ON e.ID=se.IBLOCK_ELEMENT_ID AND e.ACTIVE='Y'
      WHERE s2.IBLOCK_ID=2 AND s2.LEFT_MARGIN>=s.LEFT_MARGIN AND s2.RIGHT_MARGIN<=s.RIGHT_MARGIN) LIMIT 30"));
$p("SEO templates (iblock | entity | code | template)", $q("SELECT IBLOCK_ID, ENTITY_TYPE, ENTITY_ID, CODE, LEFT(TEMPLATE,110) FROM b_iblock_iproperty
    WHERE IBLOCK_ID IN (1,2,14) AND ENTITY_TYPE='B'"));
$p("SEO own templates on elements/sections count", $q("SELECT IBLOCK_ID, ENTITY_TYPE, CODE, COUNT(*) FROM b_iblock_iproperty
    WHERE IBLOCK_ID IN (1,2,14) AND ENTITY_TYPE<>'B' GROUP BY IBLOCK_ID, ENTITY_TYPE, CODE"));
$p("1C last changes (modified_by | count | last timestamp)", $q("SELECT MODIFIED_BY, COUNT(*), MAX(TIMESTAMP_X) FROM b_iblock_element WHERE IBLOCK_ID=2 GROUP BY MODIFIED_BY"));
$p("1C prices updated (last price timestamp per type)", $q("SELECT CATALOG_GROUP_ID, MAX(TIMESTAMP_X), SUM(TIMESTAMP_X > NOW()-INTERVAL 7 DAY) FROM b_catalog_price GROUP BY CATALOG_GROUP_ID"));
$p("Products created last 120d by month", $q("SELECT DATE_FORMAT(DATE_CREATE,'%Y-%m'), COUNT(*), SUM(ACTIVE='Y') FROM b_iblock_element WHERE IBLOCK_ID=2 GROUP BY 1 ORDER BY 1"));
echo "\n== 1C options\n";
foreach (["1C_IBLOCK_TYPE", "1C_SITE_LIST", "1C_INTERVAL", "1C_GROUP_PERMISSIONS", "1C_ELEMENT_ACTION", "1C_SECTION_ACTION", "1C_FILE_SIZE_LIMIT", "1C_USE_ZIP", "1C_USE_CRC", "1C_SKIP_ROOT_SECTION", "1C_FORCE_OFFERS", "1C_USE_OFFERS", "1C_TRANSLIT_ON_ADD", "1C_TRANSLIT_ON_UPDATE"] as $k) {
    echo $k . "=" . mb_substr(Option::get("catalog", $k, "(def)"), 0, 60) . "\n";
}
echo "\n== /upload/1c_catalog\n";
foreach (glob("$root/upload/1c_catalog/*") ?: [] as $f) printf("%s | %s | %s\n", basename($f), is_dir($f) ? "dir" : filesize($f), date("Y-m-d H:i", filemtime($f)));

$p("MAIL b_event by event and status (last 45d)", $q("SELECT EVENT_NAME, SUCCESS_EXEC, COUNT(*), MAX(DATE_INSERT) FROM b_event
    WHERE DATE_INSERT > NOW()-INTERVAL 45 DAY GROUP BY EVENT_NAME, SUCCESS_EXEC ORDER BY 1"));
$p("MAIL templates active per used event", $q("SELECT t.EVENT_NAME, COUNT(m.ID), SUM(m.ACTIVE='Y'), GROUP_CONCAT(DISTINCT LEFT(m.EMAIL_TO,40))
    FROM (SELECT DISTINCT EVENT_NAME FROM b_event) t LEFT JOIN b_event_message m ON m.EVENT_NAME=t.EVENT_NAME GROUP BY t.EVENT_NAME"));
echo "\n== MAIL settings\n";
foreach (["email_from", "all_bcc", "send_mid", "fill_to_mail", "convert_mail_header", "mail_gen_text_version", "mail_additional_parameters", "attach_images", "max_file_size", "mail_link_protocol"] as $k) {
    echo $k . "=" . mb_substr(Option::get("main", $k, "(def)"), 0, 60) . "\n";
}
$smtp = Configuration::getInstance()->get("smtp");
echo "smtp(.settings)=" . ($smtp ? json_encode(array_intersect_key((array) $smtp, array_flip(["enabled", "host", "port", "encryption_type", "debug"]))) : "null") . "\n";
$p("MAIL senders", $q("SELECT COUNT(*) FROM b_main_mail_sender"));
echo "sale_email=" . Option::get("sale", "order_email", "(def)") . "\n";

$p("ORDERS by month", $q("SELECT DATE_FORMAT(DATE_INSERT,'%Y-%m'), COUNT(*), SUM(CANCELED='Y'), ROUND(SUM(PRICE)) FROM b_sale_order GROUP BY 1 ORDER BY 1"));
$p("ORDERS last 10 (id | date | status | price | paysystem | delivery)", $q("SELECT o.ID, o.DATE_INSERT, o.STATUS_ID, o.PRICE,
    (SELECT GROUP_CONCAT(PAY_SYSTEM_NAME) FROM b_sale_order_payment WHERE ORDER_ID=o.ID), (SELECT GROUP_CONCAT(DELIVERY_NAME) FROM b_sale_order_delivery WHERE ORDER_ID=o.ID AND SYSTEM='N')
    FROM b_sale_order o ORDER BY o.ID DESC LIMIT 10"));
$p("PAY SYSTEMS active", $q("SELECT ID, NAME, ACTION_FILE, ACTIVE FROM b_sale_pay_system_action WHERE ACTIVE='Y'"));
$p("DELIVERY active", $q("SELECT ID, NAME, CLASS_NAME, ACTIVE FROM b_sale_delivery_srv WHERE ACTIVE='Y'"));
$p("STAT hits per day last 7d (day | hits | sessions | guests | new guests)", $q("SELECT DATE_STAT, HITS, SESSIONS, GUESTS, NEW_GUESTS FROM b_stat_day ORDER BY DATE_STAT DESC LIMIT 7"));
$p("STAT options", $q("SELECT NAME, LEFT(VALUE,60) FROM b_option WHERE MODULE_ID='statistic' AND NAME IN ('SAVE_HITS','SAVE_SESSION_DATA','HIT_DAYS','SESSION_DAYS','GUEST_DAYS','PATH_DAYS','SEARCHER_HIT_DAYS','ONLINE_INTERVAL','DEFENCE_ON','STAT_LIST_TOP_SIZE','RECORDS_LIMIT')"));
$p("Exceptions in event log (30d)", $q("SELECT AUDIT_TYPE_ID, LEFT(DESCRIPTION,150), COUNT(*) FROM b_event_log WHERE SEVERITY IN ('ERROR','CRITICAL','WARNING') AND TIMESTAMP_X > NOW()-INTERVAL 30 DAY GROUP BY 1,2 ORDER BY 3 DESC LIMIT 15"));
echo "\n== init.php includes / handlers\n";
foreach (file("$root/local/php_interface/init.php") as $i => $l) {
    if (preg_match('/AddEventHandler|addEventHandler|require|include|define\(/', $l)) echo ($i + 1) . ": " . trim(mb_substr($l, 0, 160)) . "\n";
}
echo "\n== error log files near root\n";
foreach (array_merge(glob("$root/*.log") ?: [], glob("$root/../logs/*") ?: [], glob("$root/../*.log") ?: [], glob("$root/local/*.log") ?: []) as $f) printf("%s | %s | %s\n", $f, filesize($f), date("Y-m-d", filemtime($f)));
