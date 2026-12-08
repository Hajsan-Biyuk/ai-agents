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
