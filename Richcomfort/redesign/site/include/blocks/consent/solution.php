<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();?>
<?
$arOptions = $arConfig['PARAMS'];
?>

<div class="licence_block filter label_block mb mb--20">
    <input type="hidden" name="aspro_<?=VENDOR_SOLUTION_NAME?>_form_validate">
    <input class="form-checkbox__input form-checkbox__input--visible" type="checkbox" id="<?=$arOptions['INPUT_ID'];?>" <?=TSolution::GetFrontParametrValue('LICENCE_CHECKED') === 'Y' ? "checked" : "";?> name="<?=$arOptions['INPUT_NAME'];?>" required value="Y">
    <label for="<?=$arOptions['INPUT_ID'];?>" class="form-checkbox__label">
        <span>
            <?include(str_replace('//', '/', $_SERVER['DOCUMENT_ROOT'].SITE_DIR."include/licenses_text.php"));?>
        </span>
        <span class="form-checkbox__box"></span>
    </label>
</div>
<?// Sheer: подписка = рекламная рассылка — отдельное согласие на рекламу (38-ФЗ ст. 18), без галочки по умолчанию?>
<?if($arOptions['INPUT_NAME'] === 'licenses_subscribe'):?>
<div class="licence_block filter label_block mb mb--20">
    <input class="form-checkbox__input form-checkbox__input--visible" type="checkbox" id="<?=$arOptions['INPUT_ID'];?>_ads" name="<?=$arOptions['INPUT_NAME'];?>_ads" required value="Y">
    <label for="<?=$arOptions['INPUT_ID'];?>_ads" class="form-checkbox__label">
        <span>
            <?include(str_replace('//', '/', $_SERVER['DOCUMENT_ROOT'].SITE_DIR."include/rc_subscribe_ads.php"));?>
        </span>
        <span class="form-checkbox__box"></span>
    </label>
</div>
<?endif;?>
