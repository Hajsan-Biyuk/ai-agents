<?php
// То же, что DoInstall модуля cursor.bitrixbridge, но со своим ключом ({{KEY}} — из admin_php.py).
use Bitrix\Main\Config\Option;
use Bitrix\Main\IO\Directory;
use Bitrix\Main\ModuleManager;

$id = "cursor.bitrixbridge";
$r = $_SERVER["DOCUMENT_ROOT"];
if (!is_file("$r/local/modules/$id/install/index.php")) {
    echo "Нет файлов модуля — сначала dist/install-via-php-console.txt";
    return;
}
if (strlen("{{KEY}}") !== 64) {
    echo "Ключ не подставлен";
    return;
}
if (!ModuleManager::isModuleInstalled($id)) {
    ModuleManager::registerModule($id);
}
Option::set($id, "api_key", "{{KEY}}");
Option::set(
    $id,
    "allowed_paths",
    "/local/templates\n/bitrix/templates\n/include",
);
Option::set(
    $id,
    "denied_paths",
    "/bitrix/.settings.php\n/bitrix/php_interface/dbconn.php\n/.env\n/local/backup",
);
Option::set($id, "allowed_ips", "");
CopyDirFiles(
    "$r/local/modules/$id/install/admin",
    "$r/bitrix/admin",
    true,
    true,
);
Directory::createDirectory("$r/local/logs/$id");
echo "Модуль: ",
    ModuleManager::isModuleInstalled($id) ? "установлен" : "НЕ установлен",
    "\n";
echo "Страница настроек: ",
    is_file("$r/bitrix/admin/cursor_bitrixbridge_settings.php") ? "ok" : "нет",
    "\n";
echo "Журналы: ", is_dir("$r/local/logs/$id") ? "ok" : "нет", "\n";
