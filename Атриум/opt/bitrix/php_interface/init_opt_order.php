<?php
// Опт, п.43 (08.12.2026): в оформлении заказа карточка покупателя (юрлицо) заполняется сама —
// пустые поля берутся из выбранного профиля, иначе из регистрации (ФИО, телефон, ИНН).

AddEventHandler("sale", "OnSaleComponentOrderProperties", "atriumOptFillOrderProps");

function atriumOptFillOrderProps(&$arUserResult, $request, &$arParams, &$arResult)
{
    global $USER;
    if (SITE_ID !== "s2" || !is_object($USER) || !$USER->IsAuthorized()) {
        return;
    }
    if ((int) $arUserResult["PERSON_TYPE_ID"] !== 2) {
        return;
    }

    $profile = [];
    if ((int) $arUserResult["PROFILE_ID"] > 0) {
        $profile = \Bitrix\Sale\OrderUserProperties::getProfileValues((int) $arUserResult["PROFILE_ID"]);
    }

    $user = CUser::GetList("id", "asc", ["ID" => (int) $USER->GetID()], [
        "SELECT" => ["UF_INN"],
        "FIELDS" => ["ID", "NAME", "LAST_NAME", "SECOND_NAME", "WORK_COMPANY", "PERSONAL_PHONE", "PERSONAL_MOBILE"],
    ])->Fetch();
    $fio = $user ? trim(preg_replace("/\s+/u", " ", $user["LAST_NAME"] . " " . $user["NAME"] . " " . $user["SECOND_NAME"])) : "";
    $fromUser = $user
        ? [
            8 => $user["WORK_COMPANY"] ?: $fio, // COMPANY — в регистрации нет названия, по умолчанию ФИО
            12 => $fio, // CONTACT_PERSON
            14 => $user["PERSONAL_PHONE"] ?: $user["PERSONAL_MOBILE"], // PHONE
            10 => $user["UF_INN"], // INN
        ]
        : [];

    foreach ([8, 12, 14, 10] as $id) {
        if (trim((string) ($arUserResult["ORDER_PROP"][$id] ?? "")) !== "") {
            continue;
        }
        $value = trim((string) ($profile[$id] ?? "")) ?: trim((string) ($fromUser[$id] ?? ""));
        if ($value !== "") {
            $arUserResult["ORDER_PROP"][$id] = $value;
        }
    }
}

// Опт (08.12.2026): фото товара для корзины и письма о заказе, когда нет анонса и детальной —
// доп. фото, затем первая картинка из «Файлов» (их же показывает карточка, см. init_files_to_more_photo.php).
function atriumOptExtraPictureId($iblockId, $productId)
{
    foreach (["MORE_PHOTO", "FILES"] as $code) {
        $res = CIBlockElement::GetProperty($iblockId, $productId, ["sort" => "asc"], ["CODE" => $code]);
        while ($p = $res->Fetch()) {
            $file = (int) $p["VALUE"] > 0 ? CFile::GetFileArray($p["VALUE"]) : false;
            if ($file && strpos($file["CONTENT_TYPE"], "image/") === 0) {
                return (int) $p["VALUE"];
            }
        }
    }
    return 0;
}
