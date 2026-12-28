<?php
// Sheer: Битрикс подключает этот файл для сайта s1 следом за общим /local/php_interface/init.php
// (тот — заявки в Telegram, исходник Richcomfort/tg). Здесь — согласие на cookie для всех ответов,
// в т.ч. AJAX Аспро (/ajax/form.php отдаёт формы со скриптами счётчиков). Откат — удалить файл.
require_once $_SERVER["DOCUMENT_ROOT"] . "/local/templates/.default/rc/consent.php";
