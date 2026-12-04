<?php if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
	die();
}
/** Форма «Рассчитаем натуральную черепицу» на посадочной /naturalnaya-cherepica/ (sk/landing-braas.php). Успех → «Спасибо». */
if (!empty($arResult["MESSAGE"])) {
	LocalRedirect("/include/spasibo.php");
}
$fp = $arParams["SKL_PROPS"];
$val = function ($code) use ($arResult) {
	return !empty($arResult["ERRORS"]) && isset($_POST["PROPERTY"][$code][0]) && !is_array($_POST["PROPERTY"][$code][0])
		? htmlspecialcharsbx($_POST["PROPERTY"][$code][0])
		: "";
};
$select = function ($code, $label, $id) use ($fp, $arResult) {
	$pid = $fp[$code];
	$enum = isset($arResult["PROPERTY_LIST_FULL"][$pid]["ENUM"]) ? $arResult["PROPERTY_LIST_FULL"][$pid]["ENUM"] : [];
	$cur = !empty($arResult["ERRORS"]) && isset($_POST["PROPERTY"][$pid][0]) ? (string) $_POST["PROPERTY"][$pid][0] : "";
	?>
		<div class="sk-form__item">
			<label class="sk-form__label" for="<?= $id ?>"><?= $label ?></label>
			<span class="skl-select">
				<select class="sk-form__input<?= $code === "WHO" ? " skl-js-who" : "" ?>" id="<?= $id ?>" name="PROPERTY[<?= $pid ?>][0]">
					<?php foreach ($enum as $e): ?>
					<option value="<?= (int) $e["ID"] ?>" data-who="<?= htmlspecialcharsbx($e["XML_ID"]) ?>"<?= $cur === (string) $e["ID"]
	? " selected"
	: "" ?>><?= htmlspecialcharsbx($e["VALUE"]) ?></option>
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
		<div class="sk-form__item">
			<label class="sk-form__label" for="skl-name">Имя</label>
			<input class="sk-form__input" id="skl-name" type="text" name="PROPERTY[NAME][0]" value="<?= $val(
   	"NAME",
   ) ?>" placeholder="Ваше имя" autocomplete="name" maxlength="100" required>
		</div>
		<div class="sk-form__item">
			<label class="sk-form__label" for="skl-phone">Телефон</label>
			<input class="sk-form__input sk-js-phone" id="skl-phone" type="tel" inputmode="numeric" name="PROPERTY[<?= $fp["PHONE"] ?>][0]" value="<?= $val(
	$fp["PHONE"],
) ?>" placeholder="+7 (___) ___-__-__" autocomplete="tel" required>
		</div>
		<?php $select("STAGE", "Этап стройки", "skl-stage"); ?>
		<div class="sk-form__item">
			<label class="sk-form__label" for="skl-area">Площадь кровли, м²</label>
			<input class="sk-form__input" id="skl-area" type="number" name="PROPERTY[<?= $fp["AREA"] ?>][0]" value="<?= $val(
	$fp["AREA"],
) ?>" placeholder="Например, 220" min="1" max="100000" inputmode="numeric">
		</div>
		<?php $select("WHO", "Кто вы", "skl-who"); ?>
		<div class="sk-form__item">
			<span class="sk-form__label">Вложение</span>
			<label class="skl-file">
				<input class="skl-file__input skl-js-file" type="file" name="PROPERTY_FILE_<?= $fp[
    	"FILE"
    ] ?>_0" accept=".pdf,.jpg,.jpeg,.png,.webp,.dwg,.dxf,.zip,.rar,.doc,.docx" data-empty="Прикрепить проект или эскиз">
				<span class="skl-file__name">Прикрепить проект или эскиз</span>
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
