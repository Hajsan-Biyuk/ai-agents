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
global $arrFilter;

$currentSection = null;
if (!empty($arrFilter['SECTION_ID'])) {
	$currentSection = \CIBlockSection::GetByID($arrFilter['SECTION_ID'])->GetNext();
	if ($currentSection) {
		$APPLICATION->AddChainItem($currentSection['NAME'], $currentSection['SECTION_PAGE_URL']);
	}
}

$cssFile = $_SERVER['DOCUMENT_ROOT'].SITE_TEMPLATE_PATH.'/css/portfolio-cards.css';
$jsFile = $_SERVER['DOCUMENT_ROOT'].SITE_TEMPLATE_PATH.'/js/portfolio-modal.js';
$cssVer = is_file($cssFile) ? filemtime($cssFile) : time();
$jsVer = is_file($jsFile) ? filemtime($jsFile) : time();

$pinSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="10" r="2.2" stroke="currentColor" stroke-width="1.8"/></svg>';
?>
<link rel="stylesheet" href="<?=SITE_TEMPLATE_PATH?>/css/portfolio-cards.css?v=<?=$cssVer?>">
<section class="portfolio portfolio_page">
	<div class="container"> 
		<div class="image-pattern">
			<img src="<?php echo SITE_TEMPLATE_PATH ?>/img/pattern.svg" alt="alt">
		</div>
		<?$APPLICATION->IncludeComponent("bitrix:breadcrumb", "bootstrap_v4", ["PATH" => "", "SITE_ID" => "s1", "START_FROM" => "0"]);?>
	
		<h1 class="title-section"><?= $currentSection ? $currentSection['NAME'] : $arParams['PAGER_TITLE'] ?></h1>

		<div class="tabs-wrap">
			<div class="btn-tab"></div>
			<ul class="tabs not-tabs">
			<? foreach($arResult["SECTIONS"] as $section){ ?>
				<li <?=($arrFilter['SECTION_ID'] == $section['ID'] ? 'class="active"' : '')?>><a href="<?=$section['SECTION_PAGE_URL']?>"><?=$section['NAME']?></a></li>
			<? } ?>
			</ul>
		</div>
		<div class="tab-container">
			<div class="tab-pane">
				<div class="portfolio-wr row">
				<?foreach($arResult["ITEMS"] as $arItem):?>
				<?
					$this->AddEditAction($arItem['ID'], $arItem['EDIT_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_EDIT"));
					$this->AddDeleteAction($arItem['ID'], $arItem['DELETE_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_DELETE"), array("CONFIRM" => GetMessage('CT_BNL_ELEMENT_DELETE_CONFIRM')));
					$images = array_values($arItem['PORTFOLIO_IMAGES'] ?? []);
					$videos = array_values($arItem['PORTFOLIO_VIDEOS'] ?? []);
					$city = trim((string)($arItem['PORTFOLIO_CITY'] ?? ''));
					$title = (string)$arItem['NAME'];
					$cover = $images[0] ?? '';
					$imagesJson = htmlspecialcharsbx(json_encode($images, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
					$videosJson = htmlspecialcharsbx(json_encode($videos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
				?>
					<div class="col-lg-4 col-md-6 col-12">
						<article
							class="portfolio-card"
							id="<?=$this->GetEditAreaId($arItem['ID']);?>"
							data-title="<?=htmlspecialcharsbx($title)?>"
							data-city="<?=htmlspecialcharsbx($city)?>"
							data-images="<?=$imagesJson?>"
							data-videos="<?=$videosJson?>"
						>
							<?if($cover):?>
							<button type="button" class="portfolio-card__image js-portfolio-open" aria-label="Открыть проект <?=htmlspecialcharsbx($title)?>">
								<img src="<?=htmlspecialcharsbx($cover)?>" alt="<?=htmlspecialcharsbx($title)?>" loading="lazy">
							</button>
							<?endif;?>
							<div class="portfolio-card__body">
								<button type="button" class="portfolio-card__title js-portfolio-open"><?=htmlspecialcharsbx($title)?></button>
								<?if($city !== ''):?>
								<div class="portfolio-card__city"><?=$pinSvg?><span><?=htmlspecialcharsbx($city)?></span></div>
								<?endif;?>
								<button type="button" class="portfolio-card__more js-portfolio-open">Подробнее о проекте</button>
							</div>
						</article>
					</div>
				<?endforeach;?>
				</div>
			</div>
		</div>
	</div>

	<div class="portfolio-modal" id="portfolioModal" hidden>
		<div class="portfolio-modal__panel" role="dialog" aria-modal="true" aria-labelledby="portfolioModalTitle">
			<div class="portfolio-modal__head">
				<div class="portfolio-modal__title-row">
					<h2 class="portfolio-modal__title" id="portfolioModalTitle" data-portfolio-title></h2>
					<button type="button" class="portfolio-modal__close" data-portfolio-close aria-label="Закрыть">
						<svg width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M5 5l10 10M15 5L5 15" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
					</button>
				</div>
				<div class="portfolio-modal__city" data-portfolio-city-row hidden>
					<span class="portfolio-modal__pin"><?=$pinSvg?></span>
					<span data-portfolio-city></span>
				</div>
			</div>
			<div class="portfolio-modal__gallery" data-portfolio-gallery hidden>
				<div class="portfolio-modal__hero-wrap">
					<img class="portfolio-modal__hero" alt="" data-portfolio-hero>
					<video class="portfolio-modal__video" data-portfolio-video playsinline preload="metadata" hidden></video>
					<button type="button" class="portfolio-modal__play" data-portfolio-play hidden aria-label="Смотреть видео">
						<svg class="portfolio-modal__play-icon" width="22" height="22" viewBox="0 0 22 22" aria-hidden="true"><path d="M8 5.5v11l9-5.5-9-5.5z" fill="currentColor"/></svg>
						<svg class="portfolio-modal__pause-icon" width="22" height="22" viewBox="0 0 22 22" aria-hidden="true"><path d="M7 5h3.2v12H7zm4.8 0H15v12h-3.2z" fill="currentColor"/></svg>
					</button>
					<div class="portfolio-modal__player" data-portfolio-player hidden>
						<input class="portfolio-modal__seek" data-portfolio-seek type="range" min="0" max="1000" value="0" step="1" aria-label="Перемотка">
						<label class="portfolio-modal__volume-wrap">
							<svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true"><path d="M3 7h2.5L9 4.2v9.6L5.5 11H3V7z" fill="currentColor"/><path d="M11.2 6.4a3.2 3.2 0 0 1 0 5.2M12.8 4.6a5.4 5.4 0 0 1 0 8.8" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
							<input class="portfolio-modal__volume" data-portfolio-volume type="range" min="0" max="1" value="1" step="0.05" aria-label="Громкость">
						</label>
					</div>
				</div>
				<div class="portfolio-modal__thumbs" data-portfolio-thumbs></div>
			</div>
			<button type="button" class="portfolio-modal__contact" data-portfolio-contact>
				Связаться с нами
				<svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
			</button>
		</div>
	</div>
</section>
<script src="<?=SITE_TEMPLATE_PATH?>/js/portfolio-modal.js?v=<?=$jsVer?>" defer></script>
