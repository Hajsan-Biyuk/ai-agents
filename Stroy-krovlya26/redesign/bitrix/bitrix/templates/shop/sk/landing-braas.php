<?php if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}
/**
 * Посадочная «Натуральная черепица Braas» (Figma «БРААС» 108:27) — /naturalnaya-cherepica/.
 * Тексты и картинки — инфоблок «Посадочная: натуральная черепица Braas» (info, код landing-braas):
 * элемент без раздела — поля страницы, разделы — списки блоков (шаги, плюсы, вопросы…).
 * Серии — товары каталога (ИБ 17), форма — инфоблок-форма landing-braas-calc (reCAPTCHA и Telegram — общие обработчики сайта).
 */
global $APPLICATION;

// Картинка из файла инфоблока: уменьшенная копия, если оригинал больше (svg — как есть)
function skl_pic($fileId, $w, $h = 0)
{
    $fileId = (int) $fileId;
    if (!$fileId) {
        return "";
    }
    $path = (string) CFile::GetPath($fileId);
    if ($path === "" || preg_match('/\.svg$/i', $path)) {
        return $path;
    }
    if (preg_match('/\.webp$/i', $path)) {
        // штатный ресайз Битрикса webp не уменьшает (отдаёт копию) — сами через GD
        $dst = "/upload/resize_cache/skl/" . $fileId . "_" . $w . ".webp";
        $abs = $_SERVER["DOCUMENT_ROOT"] . $dst;
        if (is_file($abs)) {
            return $dst;
        }
        $src = function_exists("imagecreatefromwebp")
            ? @imagecreatefromwebp($_SERVER["DOCUMENT_ROOT"] . $path)
            : false;
        if (!$src || imagesx($src) <= $w) {
            return $path;
        }
        $im = imagescale($src, $w);
        imagealphablending($im, false);
        imagesavealpha($im, true);
        CheckDirPath($abs);
        return imagewebp($im, $abs, 72) ? $dst : $path;
    }
    $r = CFile::ResizeImageGet(
        $fileId,
        ["width" => $w, "height" => $h ?: $w * 4],
        BX_RESIZE_IMAGE_PROPORTIONAL,
        false,
    );
    return !empty($r["src"]) ? $r["src"] : $path;
}

function skl_prop($p)
{
    if ($p["PROPERTY_TYPE"] === "F") {
        $id = is_array($p["VALUE"]) ? 0 : (int) $p["VALUE"];
        return $id
            ? ["src" => skl_pic($id, 1920), "m" => skl_pic($id, 800)]
            : null;
    }
    if ($p["PROPERTY_TYPE"] === "E") {
        return array_values(
            array_filter(array_map("intval", (array) $p["VALUE"])),
        );
    }
    if ($p["USER_TYPE"] === "HTML") {
        return isset($p["~VALUE"]["TEXT"]) ? trim($p["~VALUE"]["TEXT"]) : "";
    }
    if ($p["MULTIPLE"] === "Y") {
        return array_values(
            array_filter(array_map("trim", (array) $p["VALUE"]), "strlen"),
        );
    }
    return is_array($p["VALUE"]) ? "" : trim((string) $p["VALUE"]);
}

// Серии: выбранные в поле SERIES_ITEMS товары или все активные Braas из «Натуральной черепицы»
function skl_series(array $ids)
{
    $filter = ["IBLOCK_ID" => 17, "ACTIVE" => "Y"];
    $filter += $ids
        ? ["ID" => $ids]
        : [
            "SECTION_ID" => 104,
            "INCLUDE_SUBSECTIONS" => "Y",
            "PROPERTY_BREND" => 2244,
        ];
    $colorNames = [];
    if (CModule::IncludeModule("highloadblock")) {
        $hl = \Bitrix\Highloadblock\HighloadBlockTable::getList([
            "filter" => ["=NAME" => "Tsveta"],
        ])->fetch();
        if ($hl) {
            $cls = \Bitrix\Highloadblock\HighloadBlockTable::compileEntity(
                $hl,
            )->getDataClass();
            $rs = $cls::getList(["select" => ["UF_XML_ID", "UF_NAME"]]);
            while ($c = $rs->fetch()) {
                $colorNames[$c["UF_XML_ID"]] = $c["UF_NAME"];
            }
        }
    }
    $out = [];
    $rs = CIBlockElement::GetList(
        ["SORT" => "ASC", "ID" => "ASC"],
        $filter,
        false,
        ["nTopCount" => 12],
        [
            "ID",
            "IBLOCK_ID",
            "NAME",
            "DETAIL_PAGE_URL",
            "PREVIEW_PICTURE",
            "DETAIL_PICTURE",
        ],
    );
    while ($ob = $rs->GetNextElement()) {
        $f = $ob->GetFields();
        $p = $ob->GetProperties();
        $name = $f["~NAME"];
        $ceramic = mb_stripos($name, "керами") !== false;
        $series =
            trim(preg_replace("/^.*?черепица\s+(Braas\s+)?/iu", "", $name)) ?:
            $name;
        $colors = [];
        foreach ((array) $p["COLOR"]["VALUE"] as $c) {
            if ($c !== "" && $c !== null) {
                $colors[] = mb_strtolower(
                    trim(
                        preg_replace(
                            '/\s*Braas\s*$/iu',
                            "",
                            isset($colorNames[$c]) ? $colorNames[$c] : $c,
                        ),
                    ),
                );
            }
        }
        $pic = $f["PREVIEW_PICTURE"] ?: $f["DETAIL_PICTURE"];
        $out[] = [
            "url" => $f["DETAIL_PAGE_URL"],
            "name" => htmlspecialcharsbx($series),
            "alt" => htmlspecialcharsbx($name),
            "type" => $ceramic ? "Керамическая" : "Минеральная",
            "colors" => htmlspecialcharsbx(
                implode(", ", array_slice($colors, 0, 4)) .
                    (count($colors) > 4
                        ? " и ещё " . (count($colors) - 4)
                        : ""),
            ),
            "price" => $ceramic ? 0 : (float) $p["STARTSHOP_PRICE_1"]["VALUE"],
            "measure" => htmlspecialcharsbx(
                (string) $p["MEASURE"]["VALUE"] ?: "м²",
            ),
            "pic" => $pic ? skl_pic($pic, 600) : "",
        ];
    }
    return $out;
}

function skl_data()
{
    static $d = null;
    if ($d !== null) {
        return $d;
    }
    $d = [
        "ID" => 0,
        "IBLOCK_ID" => 0,
        "P" => [],
        "S" => [],
        "SERIES" => [],
        "OBJ_IBLOCK" => 0,
        "OBJ" => [],
        "FORM_IBLOCK" => 0,
        "FORM_PROPS" => [],
    ];
    $cache = new CPHPCache();
    if ($cache->InitCache(86400, "skl_braas2_" . SK_V, "/skl_braas")) {
        return $d = $cache->GetVars();
    }
    if (!CModule::IncludeModule("iblock") || !$cache->StartDataCache()) {
        return $d;
    }
    $cm = $GLOBALS["CACHE_MANAGER"];
    $cm->StartTagCache("/skl_braas");
    $cm->RegisterTag("iblock_id_17");
    $ib = CIBlock::GetList(
        [],
        [
            "CODE" => "landing-braas",
            "TYPE" => "info",
            "CHECK_PERMISSIONS" => "N",
        ],
    )->Fetch();
    if ($ib) {
        $d["IBLOCK_ID"] = (int) $ib["ID"];
        $cm->RegisterTag("iblock_id_" . $ib["ID"]);
        $ob = CIBlockElement::GetList(
            ["SORT" => "ASC", "ID" => "ASC"],
            ["IBLOCK_ID" => $ib["ID"], "ACTIVE" => "Y", "SECTION_ID" => 0],
            false,
            [
                "nTopCount" => 1,
            ],
        )->GetNextElement();
        if ($ob) {
            $f = $ob->GetFields();
            $d["ID"] = (int) $f["ID"];
            foreach ($ob->GetProperties() as $code => $p) {
                $d["P"][$code] = skl_prop($p);
            }
        }
        $secs = [];
        $rs = CIBlockSection::GetList(
            [],
            ["IBLOCK_ID" => $ib["ID"], "ACTIVE" => "Y"],
            false,
            ["ID", "CODE"],
        );
        while ($s = $rs->Fetch()) {
            $secs[$s["ID"]] = $s["CODE"];
        }
        if ($secs) {
            $rs = CIBlockElement::GetList(
                ["SORT" => "ASC", "ID" => "ASC"],
                [
                    "IBLOCK_ID" => $ib["ID"],
                    "ACTIVE" => "Y",
                    "SECTION_ID" => array_keys($secs),
                ],
                false,
                false,
                [
                    "ID",
                    "IBLOCK_SECTION_ID",
                    "NAME",
                    "PREVIEW_TEXT",
                    "PREVIEW_TEXT_TYPE",
                    "DETAIL_TEXT",
                    "DETAIL_TEXT_TYPE",
                    "PREVIEW_PICTURE",
                ],
            );
            while ($e = $rs->GetNext()) {
                $text = function ($k) use ($e) {
                    return $e[$k . "_TYPE"] === "html"
                        ? trim($e["~" . $k])
                        : nl2br(trim($e[$k]));
                };
                $d["S"][$secs[$e["IBLOCK_SECTION_ID"]]][] = [
                    "name" => $e["NAME"],
                    "text" => $text("PREVIEW_TEXT"),
                    "text2" => $text("DETAIL_TEXT"),
                    "pic" => $e["PREVIEW_PICTURE"]
                        ? skl_pic($e["PREVIEW_PICTURE"], 1040)
                        : "",
                ];
            }
        }
        $d["SERIES"] = skl_series(
            isset($d["P"]["SERIES_ITEMS"])
                ? (array) $d["P"]["SERIES_ITEMS"]
                : [],
        );
    }
    $oib = CIBlock::GetList(
        [],
        [
            "CODE" => "landing-braas-objects",
            "TYPE" => "info",
            "CHECK_PERMISSIONS" => "N",
        ],
    )->Fetch();
    if ($oib) {
        $d["OBJ_IBLOCK"] = (int) $oib["ID"];
        $cm->RegisterTag("iblock_id_" . $oib["ID"]);
        $rs = CIBlockElement::GetList(
            ["SORT" => "ASC", "ID" => "ASC"],
            ["IBLOCK_ID" => $oib["ID"], "ACTIVE" => "Y"],
            false,
            false,
            [
                "ID",
                "IBLOCK_ID",
                "NAME",
                "PREVIEW_PICTURE",
                "PROPERTY_CITY",
                "PROPERTY_AREA",
                "PROPERTY_SERIES",
                "PROPERTY_STAGE",
                "PROPERTY_STORED",
            ],
        );
        while ($e = $rs->GetNext()) {
            $v = function ($k) use ($e) {
                return trim((string) $e["PROPERTY_" . $k . "_VALUE"]);
            };
            $rows = [];
            if ($v("CITY") !== "") {
                $rows[] = "Где <b>" . $v("CITY") . "</b>";
            }
            if ($v("AREA") !== "") {
                $rows[] = "Площадь <b>" . $v("AREA") . " м²</b>";
            }
            if ($v("SERIES") !== "") {
                $rows[] = "Серия <b>" . $v("SERIES") . "</b>";
            }
            $buy = [];
            if ($v("STAGE") !== "") {
                $buy[] = "Купили на этапе " . $v("STAGE");
            }
            if ($v("STORED") !== "") {
                $buy[] =
                    ($buy ? "хранили" : "Хранили") .
                    " <b>" .
                    $v("STORED") .
                    " мес.</b>";
            }
            if ($buy) {
                $rows[] = implode(", ", $buy);
            }
            $d["OBJ"][] = [
                "name" => $e["NAME"],
                "text" => implode("<br>", $rows),
                "pic" => $e["PREVIEW_PICTURE"]
                    ? skl_pic($e["PREVIEW_PICTURE"], 1040)
                    : "",
            ];
        }
    }
    $form = CIBlock::GetList(
        [],
        [
            "CODE" => "landing-braas-calc",
            "TYPE" => "forms",
            "CHECK_PERMISSIONS" => "N",
        ],
    )->Fetch();
    if ($form) {
        $d["FORM_IBLOCK"] = (int) $form["ID"];
        $cm->RegisterTag("iblock_id_" . $form["ID"]);
        $rs = CIBlockProperty::GetList(
            ["SORT" => "ASC"],
            ["IBLOCK_ID" => $form["ID"]],
        );
        while ($p = $rs->Fetch()) {
            $d["FORM_PROPS"][$p["CODE"]] = (int) $p["ID"];
        }
    }
    $cm->EndTagCache();
    $cache->EndDataCache($d);
    return $d;
}

$D = skl_data();
$t = function ($code) use ($D) {
    // текст поля (уже экранирован)
    return isset($D["P"][$code]) && !is_array($D["P"][$code])
        ? $D["P"][$code]
        : "";
};
$list = function ($code) use ($D) {
    return isset($D["P"][$code]) && is_array($D["P"][$code])
        ? $D["P"][$code]
        : [];
};
$img = function ($code, $default, $k = "src") use ($D) {
    return !empty($D["P"][$code][$k]) ? $D["P"][$code][$k] : $default;
};
$items = function ($sec) use ($D) {
    return isset($D["S"][$sec]) ? $D["S"][$sec] : [];
};
$p = SK_PATH . "/img/braas/";
$tel = "+78652334041";
$telText = "+7 (8652) 33-40-41";
$badge = function ($text) {
    return $text === ""
        ? ""
        : '<p class="skl-badge"><span class="skl-badge__dot" aria-hidden="true"></span>' .
                $text .
                "</p>";
};
$checks = function (array $rows, $mod = "") {
    if (!$rows) {
        return "";
    }
    $h = '<ul class="skl-checks' . $mod . '">';
    foreach ($rows as $r) {
        $h .= "<li>" . preg_replace("/^\s*✓\s*/u", "", $r) . "</li>";
    }
    return $h . "</ul>";
};
$card = function ($pre, $mod, $href, $who = "") use ($t) {
    if ($t($pre . "_TITLE") === "") {
        return;
    } ?>
			<div class="skl-card<?= $mod ?>">
				<div class="skl-card__body">
					<p class="skl-card__label"><?= $t($pre . "_LABEL") ?></p>
					<h2 class="skl-card__title"><?= $t($pre . "_TITLE") ?></h2>
					<p class="skl-card__text"><?= $t($pre . "_TEXT") ?></p>
				</div>
				<?php if ($t($pre . "_BTN") !== ""): ?>
				<a class="sk-btn sk-btn--dark skl-card__btn sk-js-scroll"<?= $who
        ? ' data-skl-who="' . $who . '"'
        : "" ?> href="<?= $href ?>"><?= $t($pre . "_BTN") ?></a>
				<?php endif; ?>
			</div>
<?php
};
$money = function ($v) {
    return number_format($v, 0, "", " ");
};
?>
<main class="sk-scope sk-main skl">
	<?php if (
     $D["ID"] &&
     is_object($GLOBALS["USER"]) &&
     $GLOBALS["USER"]->IsAdmin() &&
     $APPLICATION->GetShowIncludeAreas()
 ): ?>
	<a class="sk-home-edit" href="/bitrix/admin/iblock_list_admin.php?IBLOCK_ID=<?= $D[
     "IBLOCK_ID"
 ] ?>&amp;type=info&amp;lang=ru&amp;find_section_section=-1" target="_blank">✎ Редактировать посадочную</a>
	<?php endif; ?>

	<section class="skl-hero">
		<picture>
			<source media="(max-width: 767px)" srcset="<?= $img(
       "HERO_IMAGE",
       $p . "hero-m.webp",
       "m",
   ) ?>">
			<img class="skl-bg" src="<?= $img(
       "HERO_IMAGE",
       $p . "hero.webp",
   ) ?>" alt="" width="1344" height="752" fetchpriority="high">
		</picture>
		<div class="sk-container skl-hero__inner">
			<?= $badge($t("HERO_BADGE")) ?>
			<h1 class="skl-hero__title"><?= $t("HERO_TITLE") ?:
       "Натуральная черепица Braas в Ставрополе" ?></h1>
			<p class="skl-hero__sub"><?= $t("HERO_SUBTITLE") ?></p>
			<?= $checks($list("HERO_LIST")) ?>
			<div class="skl-btns">
				<a class="sk-btn sk-js-scroll" href="#skl-calc"><?= $t("HERO_BTN_CALC") ?:
        "Получить расчёт" ?></a>
				<a class="sk-btn sk-btn--glass sk-js-scroll" href="#skl-series"><?= $t(
        "HERO_BTN_SERIES",
    ) ?:
        "Смотреть серии и цены" ?></a>
			</div>
		</div>
	</section>

	<section class="sk-section skl-stats">
		<div class="sk-container">
			<?php $APPLICATION->IncludeComponent(
       "bitrix:news.list",
       "sk",
       [
           "IBLOCK_TYPE" => "",
           "IBLOCK_ID" => 16,
           "NEWS_COUNT" => 4,
           "SORT_BY1" => "SORT",
           "SORT_ORDER1" => "ASC",
           "SORT_BY2" => "ID",
           "SORT_ORDER2" => "DESC",
           "FIELD_CODE" => [],
           "PROPERTY_CODE" => [],
           "CHECK_DATES" => "Y",
           "CACHE_TYPE" => "A",
           "CACHE_TIME" => "86400",
           "CACHE_GROUPS" => "N",
           "SET_TITLE" => "N",
           "SET_BROWSER_TITLE" => "N",
           "SET_META_KEYWORDS" => "N",
           "SET_META_DESCRIPTION" => "N",
           "SET_LAST_MODIFIED" => "N",
           "SET_STATUS_404" => "N",
           "INCLUDE_IBLOCK_INTO_CHAIN" => "N",
           "ADD_SECTIONS_CHAIN" => "N",
           "DISPLAY_TOP_PAGER" => "N",
           "DISPLAY_BOTTOM_PAGER" => "N",
           "PREVIEW_TRUNCATE_LEN" => "",
           "SK_VIEW" => "stats",
           "SK_V" => SK_V,
       ],
       false,
       ["HIDE_ICONS" => "Y"],
   ); ?>
		</div>
	</section>

	<section class="sk-section sk-section--gray skl-duo">
		<div class="sk-container skl-duo__grid">
			<?php $card("CARD1", " skl-card--blue", $t("CARD1_LINK") ?: "#skl-series"); ?>
			<?php $card("CARD2", "", $t("CARD2_LINK") ?: "#skl-why"); ?>
		</div>
	</section>

	<section class="skl-store" id="skl-store">
		<img class="skl-bg" src="<?= $img(
      "STORE_IMAGE",
      $p . "store.webp",
  ) ?>" srcset="<?= $img(
    "STORE_IMAGE",
    $p . "store.webp",
    "m",
) ?> 800w, <?= $img(
     "STORE_IMAGE",
     $p . "store.webp",
 ) ?> 1600w" sizes="100vw" alt="" width="1600" height="900" loading="lazy">
		<div class="sk-container skl-store__inner">
			<?= $badge($t("STORE_BADGE")) ?>
			<h2 class="skl-title skl-title--big"><?= $t("STORE_TITLE") ?></h2>
			<p class="skl-store__text"><?= $t("STORE_TEXT") ?></p>
			<?php if ($steps = $items("steps")): ?>
			<ol class="skl-steps">
				<?php foreach ($steps as $i => $s): ?>
				<li class="skl-step">
					<div class="skl-step__head"><span class="skl-step__num"><?= sprintf(
         "%02d",
         $i + 1,
     ) ?></span><span class="skl-bar" aria-hidden="true"></span></div>
					<h3 class="skl-step__title"><?= $s["name"] ?></h3>
					<p class="skl-step__text"><?= $s["text"] ?></p>
				</li>
				<?php endforeach; ?>
			</ol>
			<?php endif; ?>
			<?php if ($plus = $items("store-plus")): ?>
			<ul class="skl-plus">
				<?php foreach ($plus as $s): ?>
				<li class="skl-plus__item">
					<h3 class="skl-plus__title"><?= $s["name"] ?></h3>
					<p class="skl-plus__text"><?= $s["text"] ?></p>
				</li>
				<?php endforeach; ?>
			</ul>
			<?php endif; ?>
			<a class="sk-btn sk-js-scroll skl-store__btn" href="#skl-calc"><?= $t(
       "STORE_BTN",
   ) ?:
       "Зарезервировать черепицу" ?></a>
		</div>
	</section>

	<section class="sk-section skl-why" id="skl-why">
		<img class="skl-why__img" src="<?= $img(
      "WHY_IMAGE",
      $p . "why-roof.webp",
  ) ?>" alt="" width="906" height="302" loading="lazy">
		<div class="sk-container">
			<h2 class="skl-title"><?= $t("WHY_TITLE") ?></h2>
			<ul class="skl-why__grid">
				<?php foreach ($items("why") as $s): ?>
				<li class="skl-why__item">
					<?php if ($s["pic"]): ?><img class="skl-why__icon" src="<?= $s[
    "pic"
] ?>" alt="" width="82" height="82" loading="lazy"><?php endif; ?>
					<h3 class="skl-why__title"><?= $s["name"] ?></h3>
					<p class="skl-why__text"><?= $s["text"] ?></p>
				</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>

	<section class="sk-section sk-section--gray skl-cmp">
		<div class="sk-container">
			<h2 class="skl-title"><?= $t("CMP_TITLE") ?></h2>
			<p class="skl-lead"><?= $t("CMP_TEXT") ?></p>
			<div class="skl-cmp__grid">
				<?php foreach (
        [["MIN", "cmp-min.webp", "text"], ["CER", "cmp-cer.webp", "text2"]]
        as $col
    ): ?>
				<article class="skl-cmp__col">
					<h3 class="skl-cmp__name"><?= $t("CMP_" . $col[0] . "_TITLE") ?></h3>
					<img class="skl-cmp__img" src="<?= $img(
         "CMP_" . $col[0] . "_IMAGE",
         $p . $col[1],
     ) ?>" alt="" width="716" height="217" loading="lazy">
					<dl class="skl-cmp__rows">
						<?php foreach ($items("compare") as $row): ?>
						<div class="skl-cmp__row"><dt><?= $row["name"] ?></dt><dd><?= $row[
    $col[2]
] ?></dd></div>
						<?php endforeach; ?>
					</dl>
				</article>
				<?php endforeach; ?>
			</div>
			<?php if ($t("CMP_COMMON_TEXT") !== ""): ?>
			<div class="skl-cmp__common">
				<p class="skl-cmp__common-title"><?= $t("CMP_COMMON_TITLE") ?></p>
				<p><?= $t("CMP_COMMON_TEXT") ?></p>
			</div>
			<?php endif; ?>
			<div class="skl-center"><a class="sk-btn sk-js-scroll" href="#skl-calc"><?= $t(
       "CMP_BTN",
   ) ?:
       "Помогите выбрать под мой проект" ?></a></div>
		</div>
	</section>

	<section class="sk-section sk-section--dark skl-us">
		<div class="sk-container">
			<h2 class="skl-title"><?= $t("US_TITLE") ?></h2>
			<ul class="skl-us__grid">
				<?php foreach ($items("us") as $s): ?>
				<li class="skl-us__item">
					<span class="skl-us__pic"><?php if ($s["pic"]): ?><img src="<?= $s[
    "pic"
] ?>" alt="" width="205" height="205" loading="lazy"><?php endif; ?></span>
					<div class="skl-us__body">
						<h3 class="skl-us__title"><?= $s["name"] ?></h3>
						<span class="skl-bar" aria-hidden="true"></span>
						<p class="skl-us__text"><?= $s["text"] ?></p>
					</div>
				</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>

	<section class="sk-section sk-section--gray skl-duo">
		<div class="sk-container skl-duo__grid">
			<?php $card("PRO", "", "#skl-calc", "pro"); ?>
			<?php $card("ARCH", " skl-card--blue", "#skl-calc", "arch"); ?>
		</div>
	</section>

	<section class="sk-section sk-section--gray skl-series" id="skl-series">
		<div class="sk-container">
			<h2 class="skl-title"><?= $t("SERIES_TITLE") ?></h2>
			<p class="skl-lead"><?= $t("SERIES_TEXT") ?></p>
			<?php if ($D["SERIES"]): ?>
			<ul class="skl-series__list">
				<?php foreach ($D["SERIES"] as $s): ?>
				<li class="skl-series__item">
					<a class="skl-series__link" href="<?= $s["url"] ?>">
						<span class="skl-series__pic"><?php if ($s["pic"]): ?><img src="<?= $s[
    "pic"
] ?>" alt="<?= $s[
    "alt"
] ?>" width="382" height="380" loading="lazy"><?php endif; ?></span>
						<span class="skl-series__tag"><?= $s["type"] ?></span>
						<span class="skl-series__name">Серия «<?= $s["name"] ?>»</span>
						<?php if (
          $s["colors"] !== ""
      ): ?><span class="skl-series__colors">цвета: <?= $s[
    "colors"
] ?></span><?php endif; ?>
						<span class="skl-series__price"><?= $s["price"] > 0
          ? "от " . $money($s["price"]) . " ₽/" . $s["measure"]
          : "Цена после расчёта" ?></span>
						<span class="skl-series__more">Подробнее о серии</span>
					</a>
				</li>
				<?php endforeach; ?>
			</ul>
			<?php endif; ?>
			<div class="skl-center"><a class="sk-btn sk-js-scroll" href="#skl-calc"><?= $t(
       "SERIES_BTN",
   ) ?:
       "Узнать цену для моего проекта" ?></a></div>
		</div>
	</section>

	<section class="sk-section skl-est">
		<div class="sk-container">
			<h2 class="skl-title"><?= $t("EST_TITLE") ?></h2>
			<p class="skl-lead skl-lead--narrow"><?= $t("EST_TEXT") ?></p>
			<ul class="skl-est__grid">
				<?php foreach ($items("estimate") as $s): ?>
				<li class="skl-est__item">
					<h3 class="skl-est__title"><?= $s["name"] ?></h3>
					<p class="skl-est__text"><?= $s["text"] ?></p>
				</li>
				<?php endforeach; ?>
			</ul>
			<a class="sk-btn sk-js-scroll" href="#skl-calc"><?= $t("EST_BTN") ?:
       "Получить полную смету по проекту" ?></a>
		</div>
	</section>

	<?php if ($objects = $D["OBJ"]): ?>
	<section class="sk-section sk-section--gray skl-obj">
		<div class="sk-container">
			<h2 class="skl-title"><?= $t("OBJ_TITLE") ?></h2>
			<?php if (
       is_object($GLOBALS["USER"]) &&
       $GLOBALS["USER"]->IsAdmin() &&
       $APPLICATION->GetShowIncludeAreas()
   ): ?>
			<p><a href="/bitrix/admin/iblock_list_admin.php?IBLOCK_ID=<?= $D[
       "OBJ_IBLOCK"
   ] ?>&amp;type=info&amp;lang=ru" target="_blank">✎ Объекты: добавить, убрать, изменить</a></p>
			<?php endif; ?>
			<ul class="skl-obj__grid">
				<?php foreach ($objects as $s): ?>
				<li class="skl-obj__item">
					<?php if ($s["pic"]): ?><img class="skl-obj__img" src="<?= $s[
    "pic"
] ?>" alt="<?= $s[
    "name"
] ?>" width="517" height="380" loading="lazy"><?php endif; ?>
					<h3 class="skl-obj__title"><?= $s["name"] ?></h3>
					<div class="skl-obj__text"><?= $s["text"] ?></div>
				</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
	<?php endif; ?>

	<section class="sk-section skl-faq">
		<div class="sk-container">
			<h2 class="skl-title"><?= $t("FAQ_TITLE") ?: "Частые вопросы" ?></h2>
			<div class="skl-faq__list">
				<?php foreach ($items("faq") as $s): ?>
				<details class="skl-faq__item">
					<summary class="skl-faq__q"><?= $s[
         "name"
     ] ?><span class="skl-faq__icon" aria-hidden="true"></span></summary>
					<div class="skl-faq__a"><?= $s["text"] ?></div>
				</details>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<section class="skl-calc" id="skl-calc">
		<img class="skl-bg" src="<?= $img(
      "FORM_IMAGE",
      $p . "form.webp",
  ) ?>" srcset="<?= $img("FORM_IMAGE", $p . "form.webp", "m") ?> 800w, <?= $img(
     "FORM_IMAGE",
     $p . "form.webp",
 ) ?> 1600w" sizes="100vw" alt="" width="1600" height="854" loading="lazy">
		<div class="sk-container skl-calc__inner">
			<div class="skl-calc__info">
				<?= $badge($t("FORM_BADGE")) ?>
				<h2 class="skl-title skl-title--big"><?= $t("FORM_TITLE") ?></h2>
				<p class="skl-calc__sub"><?= $t("FORM_SUBTITLE") ?></p>
				<?= $checks($list("FORM_LIST")) ?>
				<a class="skl-calc__tel" href="tel:<?= $tel ?>" onclick="if(window.ym)ym(38770565,'reachGoal','Perehod_po_nomeru_telefona');"><?= $telText ?></a>
			</div>
			<div class="skl-calc__form">
				<?php if ($D["FORM_IBLOCK"] && $D["FORM_PROPS"]):
        $fp = $D["FORM_PROPS"];
        $APPLICATION->IncludeComponent(
            "bitrix:iblock.element.add.form",
            "skl_calc",
            [
                "IBLOCK_TYPE" => "forms",
                "IBLOCK_ID" => $D["FORM_IBLOCK"],
                "GROUPS" => ["1", "2"],
                "STATUS" => "ANY",
                "STATUS_NEW" => "N",
                "ELEMENT_ASSOC" => "CREATED_BY",
                "LEVEL_LAST" => "Y",
                "LIST_URL" => "",
                "SEF_MODE" => "N",
                "USE_CAPTCHA" => "N",
                "PROPERTY_CODES" => array_merge(["NAME"], array_values($fp)),
                "PROPERTY_CODES_REQUIRED" => ["NAME", $fp["PHONE"]],
                "MAX_USER_ENTRIES" => "100000",
                "MAX_LEVELS" => "100000",
                "MAX_FILE_SIZE" => 15 * 1024 * 1024,
                "DEFAULT_INPUT_SIZE" => "30",
                "RESIZE_IMAGES" => "N",
                "PREVIEW_TEXT_USE_HTML_EDITOR" => "N",
                "DETAIL_TEXT_USE_HTML_EDITOR" => "N",
                "USER_MESSAGE_ADD" => "Спасибо, ваша заявка принята.",
                "USER_MESSAGE_EDIT" => "",
                "SKL_PROPS" => $fp,
                "SKL_BTN" => $t("FORM_BTN") ?: "Получить расчёт",
            ],
            false,
            ["HIDE_ICONS" => "Y"],
        );
    endif; ?>
			</div>
		</div>
	</section>
</main>
<script src="/bitrix/templates/shop/js/jquery.validateform.js?v=20261022a"></script>
<script>
(function ($) {
	// Кнопки «Обсудить условия» / «Отправить чертежи» — сразу выбрать «Кто вы» в форме
	$(document).on('click', '[data-skl-who]', function () {
		var $o = $('.skl-js-who option[data-who="' + $(this).attr('data-skl-who') + '"]');
		if ($o.length) $o.prop('selected', true).parent().trigger('change');
	});
	$(document).on('change', '.skl-js-file', function () {
		var f = this.files && this.files[0];
		$(this).closest('.skl-file').find('.skl-file__name').text(f ? f.name : $(this).attr('data-empty'));
	});
})(jQuery);
</script>
