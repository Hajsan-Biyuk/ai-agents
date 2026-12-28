<?php
// Разовый PHP (run_php_once.py): подключить обработчик mob/mail.php к письмам сайта. Повторный запуск ничего не дублирует.
// Снять: UnRegisterModuleDependences с теми же аргументами (без сортировки).
$path = '/../local/templates/pks/mob/mail.php'; // путь считается от /bitrix
if (!file_exists($_SERVER['DOCUMENT_ROOT'] . '/bitrix' . $path)) die('no file');
UnRegisterModuleDependences('main', 'OnBeforeEventAdd', 'main', 'PksMobMail', 'onBeforeEventAdd', $path);
RegisterModuleDependences('main', 'OnBeforeEventAdd', 'main', 'PksMobMail', 'onBeforeEventAdd', 100, $path);
foreach (GetModuleEvents('main', 'OnBeforeEventAdd', true) as $h) echo $h['TO_CLASS'] ?? '', '::', $h['TO_METHOD'] ?? '', ' ', $h['TO_PATH'] ?? '', "\n";
$e = 'SALE_NEW_ORDER';
$l = 's1';
$f = ['EMAIL' => '7@noemail.pksmarket.ru'];
foreach (GetModuleEvents('main', 'OnBeforeEventAdd', true) as $h) ExecuteModuleEventEx($h, [&$e, &$l, &$f]);
echo $f['EMAIL'], "\n";
