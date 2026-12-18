<?php
// Посадочная «Битумная рулонная гидроизоляция Брит» (PDF-прототип, стиль /naturalnaya-cherepica/). Разметка — /bitrix/templates/shop/sk/landing-brit.php,
// тексты — инфоблоки «Посадочная: гидроизоляция Брит», «…: линейка», «…: объекты». Не индексируется (noindex), в sitemap не добавлять.
// Флаг: ?skl_preview=1 — показать себе (cookie на 30 дней), ?skl_preview=0 — скрыть. Остальным — 404, пока SKL_PUBLIC = false.
define("SKL_PUBLIC", true); // открыто всем 18.12.2026; false — снова только по ?skl_preview=1
if (isset($_GET["skl_preview"]) && ($_GET["skl_preview"] === "1" || $_GET["skl_preview"] === "0")) {
	setcookie("skl_preview", $_GET["skl_preview"], time() + 86400 * 30, "/gidroizolyaciya-brit/");
	$_COOKIE["skl_preview"] = $_GET["skl_preview"];
}
if (SKL_PUBLIC || (isset($_COOKIE["skl_preview"]) && $_COOKIE["skl_preview"] === "1")) {
	define("SK_LANDING", "brit"); // шапка прозрачная поверх первого экрана, без хлебных крошек и h1 страницы
	define("SK_LANDING_MENU", [ // меню шапки — якоря по блокам (макет Figma 182:103)
		["text" => "Замена в смете", "desc" => "#sklb-replace"],
		["text" => "Линейка Брит", "desc" => "#sklb-line"],
		["text" => "Объекты", "desc" => "#sklb-obj"],
		["text" => "Расчёт", "desc" => "#skl-calc"],
	]);
} else {
	define("ERROR_404", "Y");
}
require $_SERVER["DOCUMENT_ROOT"] . "/bitrix/header.php";
$APPLICATION->SetTitle("Битумная рулонная гидроизоляция Брит");
$APPLICATION->SetPageProperty("title", "Гидроизоляция Брит для подрядчиков — поставка по ЮФО и СКФО | СтройКровля");
$APPLICATION->SetPageProperty(
	"description",
	"Битумная рулонная гидроизоляция Брит от «Газпромнефть — Битумные материалы» для кровель МКД, фундаментов, мостов и тоннелей. Подбор замены материалу из сметы, расчёт за 1 рабочий день, поставка на объект по ЮФО и СКФО.",
);
$APPLICATION->SetPageProperty("robots", "noindex, nofollow");
if (defined("SK_LANDING") && defined("SK_NEW") && SK_NEW) {
	include $_SERVER["DOCUMENT_ROOT"] . "/bitrix/templates/shop/sk/landing-brit.php";
}
require $_SERVER["DOCUMENT_ROOT"] . "/bitrix/footer.php";
