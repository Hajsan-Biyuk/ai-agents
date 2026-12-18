<?php if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
	die();
}
/** Форма «Отправьте смету» на посадочной /gidroizolyaciya-brit/ (sk/landing-brit.php), по образцу skl_calc. Успех → «Спасибо». */
if (!empty($arResult["MESSAGE"])) {
	LocalRedirect("/include/spasibo.php");
}
$fp = $arParams["SKL_PROPS"];
$val = function ($code) use ($arResult) {
	return !empty($arResult["ERRORS"]) && isset($_POST["PROPERTY"][$code][0]) && !is_array($_POST["PROPERTY"][$code][0])
		? htmlspecialcharsbx($_POST["PROPERTY"][$code][0])
		: "";
};
$input = function ($code, $label, $id, $attrs, $full = false, $cls = "") use ($fp, $val) {
	$name = $code === "NAME" ? "NAME" : $fp[$code]; ?>
		<div class="sk-form__item<?= $full ? " sklb-form__full" : "" ?>">
			<label class="sk-form__label" for="<?= $id ?>"><?= $label ?></label>
			<input class="sk-form__input<?= $cls ?>" id="<?= $id ?>" name="PROPERTY[<?= $name ?>][0]" value="<?= $val($name) ?>" <?= $attrs ?>>
		</div>
<?php
};
$select = function ($code, $label, $id) use ($fp, $arResult) {
	$pid = $fp[$code];
	$enum = isset($arResult["PROPERTY_LIST_FULL"][$pid]["ENUM"]) ? $arResult["PROPERTY_LIST_FULL"][$pid]["ENUM"] : [];
	$cur = !empty($arResult["ERRORS"]) && isset($_POST["PROPERTY"][$pid][0]) ? (string) $_POST["PROPERTY"][$pid][0] : "";
	?>
		<div class="sk-form__item">
			<label class="sk-form__label" for="<?= $id ?>"><?= $label ?></label>
			<span class="skl-select">
				<select class="sk-form__input" id="<?= $id ?>" name="PROPERTY[<?= $pid ?>][0]">
					<?php foreach ($enum as $e): ?>
					<option value="<?= (int) $e["ID"] ?>"<?= $cur === (string) $e["ID"] ? " selected" : "" ?>><?= htmlspecialcharsbx($e["VALUE"]) ?></option>
					<?php endforeach; ?>
				</select>
			</span>
		</div>
<?php
};
?>
<form class="sk-form skl-form sk-js-bxform" name="iblock_add" action="<?= POST_FORM_ACTION_URI ?>#skl-calc" method="post" enctype="multipart/form-data">
	<?= bitrix_sessid_post() ?>
	<input type="hidden" name="PROPERTY[<?= $fp["PAGE"] ?>][0]" value="<?= htmlspecialcharsbx($_SERVER["HTTP_HOST"] . $GLOBALS["APPLICATION"]->GetCurPage()) ?>">
	<input type="hidden" name="PROPERTY[<?= $fp["FILE"] ?>][0]" value="">
	<input type="hidden" name="iblock_submit" value="Получить расчёт">
	<?php if (!empty($arResult["ERRORS"])): ?>
	<p class="sk-form__error" role="alert"><?= implode("<br>", $arResult["ERRORS"]) ?></p>
	<?php endif; ?>
	<div class="skl-form__grid">
		<?php
  $input("COMPANY", "Компания", "sklb-company", 'type="text" placeholder="Название организации" autocomplete="organization" maxlength="200"');
  $input("NAME", "Имя", "sklb-name", 'type="text" placeholder="Как к вам обращаться" autocomplete="name" maxlength="100" required');
  $input("PHONE", "Телефон", "sklb-phone", 'type="tel" inputmode="numeric" placeholder="+7 (___) ___-__-__" autocomplete="tel" required', false, " sk-js-phone");
  $select("REGION", "Регион объекта", "sklb-region");
  $select("OBJECT", "Тип объекта", "sklb-object");
  $input("VOLUME", "Объём, м²", "sklb-volume", 'type="text" inputmode="numeric" placeholder="например, 3000" maxlength="30"');
  $input("MATERIAL", "Материал в смете", "sklb-material", 'type="text" placeholder="Производитель и марка, если есть" maxlength="200"', true);
  ?>
		<div class="sk-form__item sklb-form__full">
			<span class="sk-form__label">Смета, ведомость или спецификация</span>
			<label class="skl-file">
				<input class="skl-file__input skl-js-file" type="file" name="PROPERTY_FILE_<?= $fp[
    	"FILE"
    ] ?>_0" accept=".pdf,.xls,.xlsx,.doc,.docx,.jpg,.jpeg,.png,.zip,.rar" data-empty="Прикрепить файл (PDF, XLSX) — необязательно">
				<span class="skl-file__name">Прикрепить файл (PDF, XLSX) — необязательно</span>
			</label>
		</div>
	</div>
	<div class="sk-form__bottom">
		<label class="sk-check">
			<input class="sk-check__input" type="checkbox" name="agree" required>
			<span class="sk-check__box" aria-hidden="true"></span>
			<span class="sk-check__text">Я согласен(а) с <a href="/politika-konfidentsialnosti/" target="_blank">политикой конфиденциальности</a> и на <a href="/soglashenie-na-obrabotku-personalnykh-dannykh/" target="_blank">обработку персональных данных</a>. Оператор: ООО «СТРОЙ КРОВЛЯ»<?= SK_INN
   	? ", ИНН " . SK_INN
   	: "" ?></span>
		</label>
		<button class="sk-btn sk-btn--block" type="submit"><?= $arParams["SKL_BTN"] ?></button>
	</div>
</form>
