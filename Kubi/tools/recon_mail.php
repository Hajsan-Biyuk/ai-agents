<?php
// разовый, только чтение: откуда берутся адреса писем
define('NO_KEEP_STATISTIC', true); define('NOT_CHECK_PERMISSIONS', true);
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';
header('Content-Type: text/plain; charset=utf-8');
use Bitrix\Main\Config\Option;
echo "main email_from=", Option::get('main','email_from'), "\n";
foreach (['sale'=>'order_email','form'=>'SEND_EMAIL'] as $m=>$o) if (\Bitrix\Main\Loader::includeModule($m)) echo "$m $o=", Option::get($m,$o), "\n";
$r = CSite::GetList('sort','asc'); while ($s=$r->Fetch()) echo "site {$s['LID']} EMAIL={$s['EMAIL']} SERVER={$s['SERVER_NAME']}\n";
echo "\n== templates ==\n";
$r = CEventMessage::GetList('id','asc',[]);
while ($m=$r->Fetch()) { $sites=implode(',',array_column(CEventMessage::GetSite($m['ID'])->arResult ?? [], 'SITE_ID'));
  echo "{$m['ID']}\t{$m['ACTIVE']}\t{$m['LID']}\t{$m['EVENT_NAME']}\tFROM={$m['EMAIL_FROM']}\tTO={$m['EMAIL_TO']}\tCC={$m['CC']}\tBCC={$m['BCC']}\t", str_replace(["\n","\r"],' ',mb_substr($m['SUBJECT'],0,80)), "\n"; }
echo "\n== last events ==\n";
global $DB; $q=$DB->Query("SELECT ID,EVENT_NAME,DATE_INSERT,SUCCESS_EXEC,C_FIELDS FROM b_event ORDER BY ID DESC LIMIT 40");
while ($e=$q->Fetch()) { $f=@unserialize($e['C_FIELDS']); $to=is_array($f)?implode(',',array_intersect_key($f,array_flip(['EMAIL_TO','EMAIL','DEFAULT_EMAIL_FROM','SALE_EMAIL']))):''; echo "{$e['ID']}\t{$e['DATE_INSERT']}\t{$e['EVENT_NAME']}\t{$e['SUCCESS_EXEC']}\t$to\n"; }
if (\Bitrix\Main\Loader::includeModule('form')) { echo "\n== web forms ==\n"; $r=CForm::GetList($by='s_id',$o='asc',[],$f); while($x=$r->Fetch()){ echo "{$x['ID']}\t{$x['SID']}\t{$x['NAME']}\tMAIL_EVENT={$x['MAIL_EVENT_TYPE']}\n"; } }
