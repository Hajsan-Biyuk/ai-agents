<?php
// разовый: шаблон SEND_FORM (#90) — от sales@ (DEFAULT_EMAIL_FROM), кому info@kub1000.ru, BCC прежние получатели
define('NO_KEEP_STATISTIC', true); define('NOT_CHECK_PERMISSIONS', true);
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';
header('Content-Type: text/plain; charset=utf-8');
$id = 90;
$m = CEventMessage::GetByID($id)->Fetch();
if (!$m || $m['EVENT_NAME'] !== 'SEND_FORM') exit("template $id not SEND_FORM\n");
echo "BEFORE\tFROM={$m['EMAIL_FROM']}\tTO={$m['EMAIL_TO']}\tCC={$m['CC']}\tBCC={$m['BCC']}\n";
$sites = []; $r = CEventMessage::GetSite($id); while ($s = $r->Fetch()) $sites[] = $s['SITE_ID'];
echo "SITES\t", implode(',', $sites), "\n";
if (($_GET['go'] ?? '') === '1') {
  $em = new CEventMessage;
  $ok = $em->Update($id, [
    'EMAIL_FROM' => '#DEFAULT_EMAIL_FROM#',
    'EMAIL_TO'   => 'info@kub1000.ru',
    'BCC'        => 'vorontsova@attikarus.ru, info@attikarus.ru, haritonova@attikarus.ru, Web-Sheer@yandex.ru',
  ]);
  echo $ok ? "UPDATED\n" : "ERROR {$em->LAST_ERROR}\n";
  $m = CEventMessage::GetByID($id)->Fetch();
  echo "AFTER\tFROM={$m['EMAIL_FROM']}\tTO={$m['EMAIL_TO']}\tCC={$m['CC']}\tBCC={$m['BCC']}\n";
}
// сборка письма без отправки — что реально подставится
$c = \Bitrix\Main\Mail\EventMessageCompiler::createInstance([
  'EVENT' => ['EVENT_NAME' => 'SEND_FORM', 'LID' => ['s1'], 'C_FIELDS' => ['EMAIL' => 'test@x', 'TITLE' => 'test', 'FIELDS' => '']],
  'MESSAGE' => $m, 'SITE' => ['s1'], 'CHARSET' => 'UTF-8',
]);
$c->compile();
echo "COMPILED\tFrom=", $c->getMailFrom(), "\tTo=", $c->getMailTo(), "\tHeaders=", json_encode($c->getMailHeaders(), JSON_UNESCAPED_UNICODE), "\n";
