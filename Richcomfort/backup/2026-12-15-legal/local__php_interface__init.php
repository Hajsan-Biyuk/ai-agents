<?php
// Sheer: заявки с форм Аспро → Telegram с шифром источника. Исходник — Cursor-sheer/Richcomfort/tg.
require_once __DIR__ . "/include/richcomfort_tg.php";
AddEventHandler("aspro.allcorp3", "OnAfterFormSend", [
    "RichcomfortTg",
    "onFormSend",
]);
AddEventHandler("main", "OnProlog", ["RichcomfortTg", "addSourceJs"]);
