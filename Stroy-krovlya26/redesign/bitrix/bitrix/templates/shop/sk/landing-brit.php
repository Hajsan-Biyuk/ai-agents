<?php if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}
/**
 * Посадочная «Битумная рулонная гидроизоляция Брит» (Figma 182:103 «БРИТ — гидроизоляция», общие блоки — как у landing-braas.php) — /gidroizolyaciya-brit/.
 * Тексты — инфоблок «Посадочная: гидроизоляция Брит» (info, landing-brit): элемент без раздела — поля страницы, разделы — списки блоков.
 * Марки — ИБ landing-brit-line (окно «Характеристики» — fancybox), объекты — ИБ landing-brit-objects,
 * форма — инфоблок-форма landing-brit-calc (reCAPTCHA и Telegram — общие обработчики сайта для типа forms).
 */
global $APPLICATION;

// Картинка из файла инфоблока: уменьшенная копия (как skl_pic в landing-braas.php: webp — через GD, штатный ресайз его не уменьшает)
function sklb_pic($fileId, $w)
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
        ["width" => $w, "height" => $w * 4],
        BX_RESIZE_IMAGE_PROPORTIONAL,
        false,
    );
    return !empty($r["src"]) ? $r["src"] : $path;
}

// Значение свойства поля страницы (строки уже экранированы Битриксом)
function sklb_prop($p)
{
    if ($p["PROPERTY_TYPE"] === "F") {
        $id = is_array($p["VALUE"]) ? 0 : (int) $p["VALUE"];
        return $id
            ? ["src" => sklb_pic($id, 1920), "m" => sklb_pic($id, 800)]
            : null;
    }
    if ($p["MULTIPLE"] === "Y") {
        return array_values(
            array_filter(array_map("trim", (array) $p["VALUE"]), "strlen"),
        );
    }
    return is_array($p["VALUE"]) ? "" : trim((string) $p["VALUE"]);
}

function sklb_data()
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
        "LINE_IBLOCK" => 0,
        "LINE" => [],
        "OBJ_IBLOCK" => 0,
        "OBJ" => [],
        "FORM_IBLOCK" => 0,
        "FORM_PROPS" => [],
    ];
    $cache = new CPHPCache();
    if ($cache->InitCache(86400, "sklb_brit2_" . SK_V, "/sklb_brit")) {
        return $d = $cache->GetVars();
    }
    if (!CModule::IncludeModule("iblock") || !$cache->StartDataCache()) {
        return $d;
    }
    $cm = $GLOBALS["CACHE_MANAGER"];
    $cm->StartTagCache("/sklb_brit");
    $ibId = function ($code, $type) use ($cm) {
        $ib = CIBlock::GetList(
            [],
            ["CODE" => $code, "TYPE" => $type, "CHECK_PERMISSIONS" => "N"],
        )->Fetch();
        if (!$ib) {
            return 0;
        }
        $cm->RegisterTag("iblock_id_" . $ib["ID"]);
        return (int) $ib["ID"];
    };
    // анонс/детальный текст: html — как есть от администратора, текст — экранирован, переносы строк сохраняются
    $text = function ($e, $k) {
        return $e[$k . "_TYPE"] === "html"
            ? trim($e["~" . $k])
            : nl2br(trim($e[$k]));
    };

    if ($d["IBLOCK_ID"] = $ibId("landing-brit", "info")) {
        $ob = CIBlockElement::GetList(
            ["SORT" => "ASC", "ID" => "ASC"],
            ["IBLOCK_ID" => $d["IBLOCK_ID"], "ACTIVE" => "Y", "SECTION_ID" => 0],
            false,
            ["nTopCount" => 1],
        )->GetNextElement();
        if ($ob) {
            $f = $ob->GetFields();
            $d["ID"] = (int) $f["ID"];
            foreach ($ob->GetProperties() as $code => $p) {
                $d["P"][$code] = sklb_prop($p);
            }
        }
        $secs = [];
        $rs = CIBlockSection::GetList(
            [],
            ["IBLOCK_ID" => $d["IBLOCK_ID"], "ACTIVE" => "Y"],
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
                    "IBLOCK_ID" => $d["IBLOCK_ID"],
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
                $d["S"][$secs[$e["IBLOCK_SECTION_ID"]]][] = [
                    "name" => $e["NAME"],
                    "text" => $text($e, "PREVIEW_TEXT"),
                    "text2" => $text($e, "DETAIL_TEXT"),
                    "pic" => $e["PREVIEW_PICTURE"]
                        ? sklb_pic($e["PREVIEW_PICTURE"], 600)
                        : "",
                ];
            }
        }
    }

    if ($d["LINE_IBLOCK"] = $ibId("landing-brit-line", "info")) {
        $rs = CIBlockElement::GetList(
            ["SORT" => "ASC", "ID" => "ASC"],
            ["IBLOCK_ID" => $d["LINE_IBLOCK"], "ACTIVE" => "Y"],
            false,
            false,
            [
                "ID",
                "IBLOCK_ID",
                "NAME",
                "PREVIEW_TEXT",
                "PREVIEW_TEXT_TYPE",
                "PREVIEW_PICTURE",
            ],
        );
        while ($ob = $rs->GetNextElement()) {
            $f = $ob->GetFields();
            $p = $ob->GetProperties();
            $specs = [];
            foreach ((array) $p["SPECS"]["VALUE"] as $i => $v) {
                $v = trim((string) $v);
                if ($v !== "") {
                    $specs[] = [
                        $v,
                        trim((string) $p["SPECS"]["DESCRIPTION"][$i]),
                    ];
                }
            }
            $d["LINE"][] = [
                "id" => (int) $f["ID"],
                "name" => $f["NAME"],
                "text" => $text($f, "PREVIEW_TEXT"),
                "meta" => trim((string) $p["META"]["VALUE"]),
                "price" => trim((string) $p["PRICE"]["VALUE"]),
                "specs" => $specs,
                "cta" => !empty($p["CTA"]["VALUE"]),
                "btn" => trim((string) $p["BTN"]["VALUE"]),
                "pic" => $f["PREVIEW_PICTURE"]
                    ? sklb_pic($f["PREVIEW_PICTURE"], 600)
                    : "",
            ];
        }
    }

    if ($d["OBJ_IBLOCK"] = $ibId("landing-brit-objects", "info")) {
        $rs = CIBlockElement::GetList(
            ["SORT" => "ASC", "ID" => "ASC"],
            ["IBLOCK_ID" => $d["OBJ_IBLOCK"], "ACTIVE" => "Y"],
            false,
            false,
            [
                "ID",
                "IBLOCK_ID",
                "NAME",
                "PREVIEW_PICTURE",
                "PROPERTY_CITY",
                "PROPERTY_VOLUME",
                "PROPERTY_BRAND",
                "PROPERTY_TERM",
            ],
        );
        while ($e = $rs->GetNext()) {
            $v = function ($k) use ($e) {
                return trim((string) $e["PROPERTY_" . $k . "_VALUE"]);
            };
            // все четыре строки, пустое — прочерк (как в макете)
            $vol = $v("VOLUME");
            $d["OBJ"][] = [
                "name" => $e["NAME"],
                "rows" => [
                    ["Где", $v("CITY") ?: "—"],
                    [
                        "Объём",
                        ($vol !== ""
                            ? number_format((float) $vol, 0, ",", " ")
                            : "—") . " м²",
                    ],
                    ["Марка", $v("BRAND") ?: "—"],
                    ["Поставка", $v("TERM") ?: "—"],
                ],
                "pic" => $e["PREVIEW_PICTURE"]
                    ? sklb_pic($e["PREVIEW_PICTURE"], 1040)
                    : "",
            ];
        }
    }

    if ($d["FORM_IBLOCK"] = $ibId("landing-brit-calc", "forms")) {
        $rs = CIBlockProperty::GetList(
            ["SORT" => "ASC"],
            ["IBLOCK_ID" => $d["FORM_IBLOCK"]],
        );
        while ($p = $rs->Fetch()) {
            $d["FORM_PROPS"][$p["CODE"]] = (int) $p["ID"];
        }
    }
    $cm->EndTagCache();
    $cache->EndDataCache($d);
    return $d;
}

$D = sklb_data();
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
$img = function ($code, $k = "src") use ($D) {
    return !empty($D["P"][$code][$k]) ? $D["P"][$code][$k] : "";
};
$items = function ($sec) use ($D) {
    return isset($D["S"][$sec]) ? $D["S"][$sec] : [];
};
$admin =
    is_object($GLOBALS["USER"]) &&
    $GLOBALS["USER"]->IsAdmin() &&
    $APPLICATION->GetShowIncludeAreas();
$editLink = function ($iblockId, $text) use ($admin) {
    return $admin && $iblockId
        ? '<p class="sklb-edit"><a href="/bitrix/admin/iblock_list_admin.php?IBLOCK_ID=' .
                $iblockId .
                '&amp;type=info&amp;lang=ru" target="_blank">✎ ' .
                $text .
                "</a></p>"
        : "";
};
$tel = "+78652334041";
$telText = "+7 (8652) 33-40-41";
$badge = function ($text) {
    return $text === ""
        ? ""
        : '<p class="skl-badge"><span class="skl-badge__dot" aria-hidden="true"></span>' .
                $text .
                "</p>";
};
$checks = function (array $rows) {
    if (!$rows) {
        return "";
    }
    $h = '<ul class="skl-checks">';
    foreach ($rows as $r) {
        $h .= "<li>" . preg_replace("/^\s*✓\s*/u", "", $r) . "</li>";
    }
    return $h . "</ul>";
};
// Серая заглушка вместо фото, пока его не загрузили в инфоблок
$ph = function ($class) {
    return '<span class="sklb-ph ' .
        $class .
        '" aria-hidden="true"><svg viewBox="0 0 64 64" width="56" height="56" fill="none" stroke="currentColor" stroke-width="2"><rect x="6" y="12" width="52" height="40" rx="4"/><circle cx="22" cy="26" r="5"/><path d="M6 46l16-13 12 9 8-6 16 12"/></svg></span>';
};
$card = function ($pre, $mod) use ($t) {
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
				<a class="sk-btn skl-card__btn sk-js-scroll" href="<?= $t($pre . "_LINK") ?:
        "#skl-calc" ?>"><?= $t($pre . "_BTN") ?></a>
				<?php endif; ?>
			</div>
<?php
};
// Шаги с круглой картинкой: «Замена в смете» (4) и «Как мы работаем» (5)
$steps = function (array $rows, $mod = "") {
    if (!$rows) {
        return;
    } ?>
			<ol class="sklb-steps<?= $mod ?>">
				<?php foreach ($rows as $i => $s): ?>
				<li class="sklb-step">
					<?php if ($s["pic"]): ?><img class="sklb-step__pic" src="<?= $s[
    "pic"
] ?>" alt="" width="210" height="210" loading="lazy"><?php endif; ?>
					<span class="sklb-step__num"><?= sprintf("%02d", $i + 1) ?></span>
					<h3 class="sklb-step__title"><?= $s["name"] ?></h3>
					<span class="sklb-bar" aria-hidden="true"></span>
					<p class="sklb-step__text"><?= $s["text"] ?></p>
				</li>
				<?php endforeach; ?>
			</ol>
<?php
};
// Ссылка карточки марки: окно характеристик или к форме
$more = function ($s) {
    if ($s["specs"]) {
        return '<button class="sklb-card__more" type="button" data-fancybox data-src="#sklb-spec-' .
            $s["id"] .
            '" data-options=\'{"touch":false}\'>' .
            ($s["btn"] ?: "Характеристики") .
            '&nbsp;<span aria-hidden="true">→</span></button>';
    }
    return '<a class="sklb-card__more sk-js-scroll" href="#skl-calc">' .
        ($s["btn"] ?: "Запросить характеристики") .
        '&nbsp;<span aria-hidden="true">→</span></a>';
};
$heroPic = $img("HERO_IMAGE");
$formPic = $img("FORM_IMAGE");
$lineCards = array_values(array_filter($D["LINE"], fn($s) => !$s["cta"]));
$lineWide = array_values(array_filter($D["LINE"], fn($s) => $s["cta"]));
?>
<main class="sk-scope sk-main skl sklb">
	<?php if ($admin && $D["ID"]): ?>
	<a class="sk-home-edit" href="/bitrix/admin/iblock_list_admin.php?IBLOCK_ID=<?= $D[
     "IBLOCK_ID"
 ] ?>&amp;type=info&amp;lang=ru&amp;find_section_section=-1" target="_blank">✎ Редактировать посадочную</a>
	<?php endif; ?>

	<section class="skl-hero<?= $heroPic ? "" : " sklb-plain" ?>">
		<?php if ($heroPic): ?>
		<picture>
			<source media="(max-width: 767px)" srcset="<?= $img("HERO_IMAGE", "m") ?>">
			<img class="skl-bg" src="<?= $heroPic ?>" alt="" width="1920" height="990" fetchpriority="high">
		</picture>
		<?php endif; ?>
		<div class="sk-container skl-hero__inner">
			<?= $badge($t("HERO_BADGE")) ?>
			<h1 class="skl-hero__title"><?= $t("HERO_TITLE") ?:
       "Битумная рулонная гидроизоляция Брит" ?></h1>
			<?php if ($t("HERO_SUBTITLE") !== ""): ?><p class="skl-hero__sub"><?= $t(
    "HERO_SUBTITLE",
) ?></p><?php endif; ?>
			<?php if ($t("HERO_TEXT") !== ""): ?><p class="sklb-hero__text"><?= $t(
    "HERO_TEXT",
) ?></p><?php endif; ?>
			<?= $checks($list("HERO_LIST")) ?>
			<div class="skl-btns">
				<a class="sk-btn sk-js-scroll" href="#skl-calc"><?= $t("HERO_BTN_CALC") ?:
        "Отправить смету на расчёт" ?></a>
				<a class="sk-btn sk-btn--glass sk-js-scroll" href="#sklb-line"><?= $t(
        "HERO_BTN_LINE",
    ) ?:
        "Смотреть линейку Брит" ?></a>
			</div>
		</div>
	</section>

	<?php if ($stats = $items("stats")): ?>
	<section class="sk-section skl-stats sklb-stats">
		<div class="sk-container">
			<ul class="sk-stats">
				<?php foreach ($stats as $s): ?>
				<li class="sk-stat">
					<span class="sk-stat__num"><?= $s["name"] ?></span>
					<span class="sk-stat__bar" aria-hidden="true"></span>
					<span class="sk-stat__text"><?= $s["text"] ?></span>
				</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
	<?php endif; ?>

	<section class="sk-section sk-section--gray skl-duo">
		<div class="sk-container skl-duo__grid">
			<?php $card("CARD1", " skl-card--blue"); ?>
			<?php $card("CARD2", ""); ?>
		</div>
	</section>

	<section class="sk-section sk-section--dark sklb-replace" id="sklb-replace">
		<div class="sk-container">
			<?php if ($t("REPLACE_BADGE") !== ""): ?><p class="sklb-kicker"><?= $t(
    "REPLACE_BADGE",
) ?></p><?php endif; ?>
			<h2 class="skl-title sklb-replace__title"><?= $t("REPLACE_TITLE") ?></h2>
			<?php if ($t("REPLACE_TEXT") !== ""): ?><p class="skl-lead"><?= $t(
    "REPLACE_TEXT",
) ?></p><?php endif; ?>
			<?php $steps($items("steps")); ?>
		</div>
	</section>

	<?php if ($rows = $items("compare")):
     $c1 = $t("CMP_COL1") ?: "Брит Премиум";
     $c2 = $t("CMP_COL2") ?: "Материал из вашей сметы"; ?>
	<section class="sk-section sklb-cmp">
		<div class="sk-container">
			<h2 class="skl-title"><?= $t("CMP_TITLE") ?></h2>
			<?php if ($t("CMP_NOTE") !== ""): ?><p class="skl-lead sklb-cmp__note"><?= $t(
    "CMP_NOTE",
) ?></p><?php endif; ?>
			<table class="sklb-cmp__table">
				<thead>
					<tr>
						<th scope="col">Параметр</th>
						<th scope="col"><?= $c1 ?></th>
						<th scope="col"><?= $c2 ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($rows as $r): ?>
					<tr>
						<th scope="row"><?= $r["name"] ?></th>
						<td data-label="<?= $c1 ?>"><?= $r["text"] ?></td>
						<td data-label="<?= $c2 ?>"><?= $r["text2"] !== ""
          ? $r["text2"]
          : '<span aria-hidden="true">—</span><span class="sklb-sr">заполним по вашей смете</span>' ?></td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<a class="sk-btn sk-js-scroll sklb-btn" href="#skl-calc"><?= $t("REPLACE_BTN") ?:
       "Сравнить с моей сметой" ?></a>
		</div>
	</section>
	<?php
 endif; ?>

	<section class="sk-section sk-section--gray sklb-why">
		<div class="sk-container">
			<h2 class="skl-title"><?= $t("WHY_TITLE") ?: "Почему Брит" ?></h2>
			<?php if ($t("WHY_TEXT") !== ""): ?><p class="skl-lead"><?= $t(
    "WHY_TEXT",
) ?></p><?php endif; ?>
			<ul class="sklb-why__grid">
				<?php foreach ($items("why") as $i => $s): ?>
				<li class="sklb-why__item">
					<?php if ($s["pic"]): ?><img class="sklb-why__pic" src="<?= $s[
    "pic"
] ?>" alt="" width="116" height="116" loading="lazy"><?php else: ?><span class="sklb-num" aria-hidden="true"><?= sprintf(
    "%02d",
    $i + 1,
) ?></span><?php endif; ?>
					<h3 class="sklb-why__title"><?= $s["name"] ?></h3>
					<span class="sklb-bar" aria-hidden="true"></span>
					<p class="sklb-why__text"><?= $s["text"] ?></p>
				</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>

	<section class="sk-section sklb-types" id="sklb-types">
		<div class="sk-container">
			<h2 class="skl-title"><?= $t("TYPES_TITLE") ?: "Для каких объектов" ?></h2>
			<?php if ($t("TYPES_TEXT") !== ""): ?><p class="skl-lead"><?= $t(
    "TYPES_TEXT",
) ?></p><?php endif; ?>
			<ul class="sklb-types__grid">
				<?php foreach ($items("types") as $s): ?>
				<li class="sklb-types__item">
					<?= $s["pic"]
         ? '<img class="sklb-types__pic" src="' .
             $s["pic"] .
             '" alt="' .
             $s["name"] .
             '" width="517" height="270" loading="lazy">'
         : $ph("sklb-types__pic") ?>
					<h3 class="sklb-types__title"><?= $s["name"] ?></h3>
					<p class="sklb-types__text"><?= $s["text"] ?></p>
				</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>

	<section class="sk-section sk-section--dark skl-us sklb-us">
		<div class="sk-container">
			<h2 class="skl-title"><?= $t("US_TITLE") ?></h2>
			<ul class="skl-us__grid">
				<?php foreach ($items("us") as $s): ?>
				<li class="skl-us__item">
					<?php if ($s["pic"]): ?><span class="skl-us__pic"><img src="<?= $s[
    "pic"
] ?>" alt="" width="188" height="188" loading="lazy"></span><?php endif; ?>
					<div class="skl-us__body">
						<h3 class="skl-us__title"><?= $s["name"] ?></h3>
						<span class="sklb-bar" aria-hidden="true"></span>
						<p class="skl-us__text"><?= $s["text"] ?></p>
					</div>
				</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>

	<section class="sk-section sk-section--gray sklb-line" id="sklb-line">
		<div class="sk-container">
			<h2 class="skl-title"><?= $t("LINE_TITLE") ?: "Линейка Брит" ?></h2>
			<?php if ($t("LINE_TEXT") !== ""): ?><p class="skl-lead"><?= $t(
    "LINE_TEXT",
) ?></p><?php endif; ?>
			<?= $editLink($D["LINE_IBLOCK"], "Марки: добавить, убрать, изменить") ?>
			<?php if ($lineCards): ?>
			<ul class="sklb-line__grid">
				<?php foreach ($lineCards as $s): ?>
				<li class="sklb-card">
					<?= $s["pic"]
         ? '<img class="sklb-card__pic" src="' .
             $s["pic"] .
             '" alt="' .
             $s["name"] .
             '" width="382" height="245" loading="lazy">'
         : $ph("sklb-card__pic") ?>
					<div class="sklb-card__body">
						<div class="sklb-card__info">
							<h3 class="sklb-card__name"><?= $s["name"] ?></h3>
							<p class="sklb-card__text"><?= $s["text"] ?></p>
							<?php if ($s["meta"] !== ""): ?><p class="sklb-card__meta"><?= $s[
           "meta"
       ] ?></p><?php endif; ?>
						</div>
						<div class="sklb-card__buy">
							<p class="sklb-card__price"><?= $s["price"] !== ""
           ? $s["price"]
           : "Цена по запросу" ?></p>
							<?= $more($s) ?>
						</div>
					</div>
				</li>
				<?php endforeach; ?>
			</ul>
			<?php endif; ?>
			<?php foreach ($lineWide as $s): ?>
			<div class="sklb-wide">
				<?php if ($s["pic"]): ?><img class="sklb-wide__pic" src="<?= $s[
    "pic"
] ?>" alt="<?= $s["name"] ?>" width="330" height="220" loading="lazy"><?php endif; ?>
				<div class="sklb-wide__body">
					<h3 class="sklb-wide__name"><?= $s["name"] ?></h3>
					<p class="sklb-wide__text"><?= $s["text"] ?></p>
					<p class="sklb-wide__price"><?= $s["price"] !== ""
         ? $s["price"]
         : "Цена по запросу" ?></p>
					<a class="sk-btn sk-js-scroll" href="#skl-calc"><?= $s["btn"] ?:
         "Подобрать под задачу" ?></a>
				</div>
			</div>
			<?php endforeach; ?>
			<a class="sk-btn sk-js-scroll sklb-btn" href="#skl-calc"><?= $t("LINE_BTN") ?:
       "Получить цену для объекта" ?></a>
		</div>
	</section>

	<?php if ($D["OBJ"]): ?>
	<section class="sk-section sklb-obj" id="sklb-obj">
		<div class="sk-container">
			<h2 class="skl-title"><?= $t("OBJ_TITLE") ?></h2>
			<?= $editLink($D["OBJ_IBLOCK"], "Объекты: добавить, убрать, изменить") ?>
			<ul class="sklb-obj__grid">
				<?php foreach ($D["OBJ"] as $s): ?>
				<li class="sklb-obj__item">
					<?= $s["pic"]
         ? '<img class="sklb-obj__pic" src="' .
             $s["pic"] .
             '" alt="' .
             $s["name"] .
             '" width="517" height="290" loading="lazy">'
         : $ph("sklb-obj__pic") ?>
					<h3 class="sklb-obj__title"><?= $s["name"] ?></h3>
					<dl class="sklb-obj__rows">
						<?php foreach ($s["rows"] as $r): ?><div><dt><?= $r[0] ?></dt><dd><?= $r[1] ?></dd></div><?php endforeach; ?>
					</dl>
				</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
	<?php endif; ?>

	<?php if ($process = $items("process")): ?>
	<section class="sk-section sk-section--dark sklb-process">
		<div class="sk-container">
			<h2 class="skl-title"><?= $t("PROCESS_TITLE") ?></h2>
			<?php $steps($process, " sklb-steps--5"); ?>
			<a class="sk-btn sk-js-scroll sklb-btn" href="#skl-calc"><?= $t("HERO_BTN_CALC") ?:
       "Отправить смету на расчёт" ?></a>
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

	<section class="skl-calc<?= $formPic ? "" : " sklb-plain" ?>" id="skl-calc">
		<?php if ($formPic): ?>
		<img class="skl-bg" src="<?= $formPic ?>" srcset="<?= $img(
      "FORM_IMAGE",
      "m",
  ) ?> 800w, <?= $formPic ?> 1600w" sizes="100vw" alt="" width="1600" height="854" loading="lazy">
		<?php endif; ?>
		<div class="sk-container skl-calc__inner">
			<div class="skl-calc__info">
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
            "skl_brit",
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
                "SKL_BTN" => $t("FORM_BTN") ?: "Получить расчёт и подбор",
            ],
            false,
            ["HIDE_ICONS" => "Y"],
        );
    endif; ?>
			</div>
		</div>
	</section>

	<?php foreach ($D["LINE"] as $s):
     if (!$s["specs"] || $s["cta"]) {
         continue;
     } ?>
	<div class="sk-scope sk-modal sklb-modal" id="sklb-spec-<?= $s["id"] ?>" style="display:none">
		<div class="sklb-modal__in">
			<div class="sklb-modal__head">
				<?php if ($s["pic"]): ?><img class="sklb-modal__pic" src="<?= $s[
    "pic"
] ?>" alt="" width="120" height="120" loading="lazy"><?php endif; ?>
				<div>
					<h3 class="sklb-modal__title"><?= $s["name"] ?></h3>
					<p class="sklb-modal__text"><?= $s["text"] ?></p>
				</div>
			</div>
			<dl class="sklb-modal__specs">
				<?php foreach ($s["specs"] as $r): ?>
				<div class="sklb-modal__row"><dt><?= $r[0] ?></dt><dd><?= $r[1] ?></dd></div>
				<?php endforeach; ?>
			</dl>
			<?php if ($t("LINE_NOTE") !== ""): ?><p class="sklb-modal__note"><?= $t(
    "LINE_NOTE",
) ?></p><?php endif; ?>
			<a class="sk-btn sk-js-scroll sklb-modal__btn" href="#skl-calc" data-fancybox-close><?= $t(
       "LINE_BTN",
   ) ?:
       "Получить цену для объекта" ?></a>
		</div>
	</div>
	<?php
 endforeach; ?>
</main>
<script src="/bitrix/templates/shop/js/jquery.validateform.js?v=20261022a"></script>
<script>
(function ($) {
	$(document).on('change', '.skl-js-file', function () {
		var f = this.files && this.files[0];
		$(this).closest('.skl-file').find('.skl-file__name').text(f ? f.name : $(this).attr('data-empty'));
	});
})(jQuery);
</script>
