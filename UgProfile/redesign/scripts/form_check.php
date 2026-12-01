<?php
$m = CEventMessage::GetByID(101)->Fetch();
echo "tpl101: active=", $m['ACTIVE'], " event=", $m['EVENT_NAME'], " to=", $m['EMAIL_TO'], " lid=", implode(',', (array)$m['LID']), "\n";
echo "email_from=", COption::GetOptionString('main', 'email_from'), "\n";
$dir = $_SERVER['DOCUMENT_ROOT'].'/_fvlogsfv_';
$files = glob($dir.'/_*_user.log') ?: []; sort($files);
foreach (array_slice($files, -14) as $f) {
	$t = file_get_contents($f);
	$tg = substr_count($t, 'telegram'); $rc = preg_match_all('/reCAPTCHA: отклонено/u', $t); $rn = substr_count($t, 'siteverify не ответил');
	echo basename($f), " size=", strlen($t), " tg_errors=", $tg, " recaptcha_rejected=", $rc, " siteverify_down=", $rn, "\n";
}
$last = end($files); if ($last) { preg_match_all('/reCAPTCHA: отклонено (\{.*?\})/u', file_get_contents($last), $mm); foreach (array_slice($mm[1], -3) as $x) echo "  ", $x, "\n"; }
// последние файлы-вложения форм
$r = CFile::GetList(['ID' => 'DESC'], ['MODULE_ID' => 'mailatt']); $i = 0; while (($f = $r->Fetch()) && $i++ < 3) echo "mailatt ", $f['TIMESTAMP_X'], "\n";
