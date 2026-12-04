<?php
// Посадочная под Яндекс.Директ (Figma «БРААС»). Разметка — /bitrix/templates/shop/sk/landing-braas.php,
// тексты — инфоблок «Посадочная: натуральная черепица Braas». Не индексируется (noindex), в sitemap не добавлять.
// Флаг: ?skl_preview=1 — показать себе (cookie на 30 дней), ?skl_preview=0 — скрыть. Остальным — 404, пока SKL_PUBLIC = false.
define("SKL_PUBLIC", true); // открыто всем 04.12.2026; false — снова только по ?skl_preview=1
if (isset($_GET["skl_preview"]) && ($_GET["skl_preview"] === "1" || $_GET["skl_preview"] === "0")) {
	setcookie("skl_preview", $_GET["skl_preview"], time() + 86400 * 30, "/naturalnaya-cherepica/");
	$_COOKIE["skl_preview"] = $_GET["skl_preview"];
}
if (SKL_PUBLIC || (isset($_COOKIE["skl_preview"]) && $_COOKIE["skl_preview"] === "1")) {
	define("SK_LANDING", "braas"); // шапка прозрачная поверх первого экрана, без хлебных крошек и h1 страницы
} else {
	define("ERROR_404", "Y");
}
require $_SERVER["DOCUMENT_ROOT"] . "/bitrix/header.php";
$APPLICATION->SetTitle("Натуральная черепица Braas в Ставрополе");
$APPLICATION->SetPageProperty("title", "Натуральная черепица Braas в Ставрополе — купить с бесплатным хранением | СтройКровля");
$APPLICATION->SetPageProperty(
	"description",
	"Минеральная и керамическая черепица Braas от официального дистрибьютора в Ставрополе. Расчёт по проекту за 1 рабочий день, цена фиксируется при оплате, бесплатное хранение до начала кровельных работ.",
);
$APPLICATION->SetPageProperty("robots", "noindex, nofollow");
if (defined("SK_LANDING") && defined("SK_NEW") && SK_NEW) {
	include $_SERVER["DOCUMENT_ROOT"] . "/bitrix/templates/shop/sk/landing-braas.php";
}
require $_SERVER["DOCUMENT_ROOT"] . "/bitrix/footer.php";
