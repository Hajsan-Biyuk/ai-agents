<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
/** @var array $arParams */
/** @var array $arResult */
/** @global CMain $APPLICATION */
/** @global CUser $USER */
/** @global CDatabase $DB */
/** @var CBitrixComponentTemplate $this */
/** @var string $templateName */
/** @var string $templateFile */
/** @var string $templateFolder */
/** @var string $componentPath */
/** @var CBitrixComponent $component */
$this->setFrameMode(true);

if (!function_exists("ugProfileBillbordImage"))
{
	function ugProfileBillbordImage($picture, $width)
	{
		$orig = "";
		if (is_array($picture) && !empty($picture["SRC"]))
		{
			$orig = (string)$picture["SRC"];
		}
		if ($orig === "")
		{
			return "";
		}

		$root = rtrim((string)($_SERVER["DOCUMENT_ROOT"] ?? ""), "/");
		$rel = "/local/templates/profile/img/billbord/".substr(md5($orig."|".(int)$width."|v1"), 0, 16).".jpg";
		if ($root !== "" && is_file($root.$rel))
		{
			return $rel;
		}

		return $orig;
	}
}
?>
<div class="slider-billbord">
<?
$slideIndex = 0;
foreach($arResult["ITEMS"] as $arItem):
	$this->AddEditAction($arItem['ID'], $arItem['EDIT_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_EDIT"));
	$this->AddDeleteAction($arItem['ID'], $arItem['DELETE_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_DELETE"), array("CONFIRM" => GetMessage('CT_BNL_ELEMENT_DELETE_CONFIRM')));
	$picture = (isset($arItem["PREVIEW_PICTURE"]) && is_array($arItem["PREVIEW_PICTURE"])) ? $arItem["PREVIEW_PICTURE"] : array();
	$large = ugProfileBillbordImage($picture, 1920);
	$small = ugProfileBillbordImage($picture, 960);
	$src = $large !== "" ? $large : (string)($picture["SRC"] ?? "");
	$srcset = "";
	if ($small !== "" && $large !== "" && $small !== $large && strpos($small, "/img/billbord/") !== false && strpos($large, "/img/billbord/") !== false)
	{
		$srcset = $small." 960w, ".$large." 1920w";
	}
	$alt = trim((string)($arItem["NAME"] ?? ""));
	if ($alt === "" || preg_match("/^Сл\\s*\\d+$/u", $alt))
	{
		$alt = "Металлопрофиль Юг Профиль";
	}
	$isFirst = ($slideIndex === 0);
	$slideIndex++;
?>
	<div>
		<div class="slider-billbord__image" id="<?=$this->GetEditAreaId($arItem['ID']);?>">
			<img src="<?=htmlspecialcharsbx($src)?>"<?if($srcset !== ""):?> srcset="<?=htmlspecialcharsbx($srcset)?>" sizes="100vw"<?endif;?> alt="<?=htmlspecialcharsbx($alt)?>" width="1920" height="800" decoding="async" loading="eager" fetchpriority="<?=$isFirst ? "high" : "low"?>">
		</div>
	</div>
<?endforeach;?>
</div>
