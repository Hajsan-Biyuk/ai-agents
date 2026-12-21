<?php
// Разведка инфоблока 4 «слайдер» (только чтение)
CModule::IncludeModule('iblock');
$ib = CIBlock::GetByID(4)->Fetch();
echo 'IB ', $ib['ID'], ' ', $ib['NAME'], ' type=', $ib['IBLOCK_TYPE_ID'], ' code=', $ib['CODE'], ' ver=', $ib['VERSION'], "\n";
$p = CIBlockProperty::GetList(['SORT' => 'ASC'], ['IBLOCK_ID' => 4]);
while ($x = $p->Fetch()) echo 'prop ', $x['ID'], ' ', $x['CODE'], ' "', $x['NAME'], '" type=', $x['PROPERTY_TYPE'], ($x['USER_TYPE'] ? '/' . $x['USER_TYPE'] : ''), ' mult=', $x['MULTIPLE'], ' link=', $x['LINK_IBLOCK_ID'], ' sort=', $x['SORT'], ' act=', $x['ACTIVE'], ' ftype=', $x['FILE_TYPE'], "\n";
$r = CIBlockElement::GetList(['SORT' => 'ASC', 'ID' => 'ASC'], ['IBLOCK_ID' => 4], false, false, ['ID', 'NAME', 'ACTIVE', 'SORT', 'ACTIVE_FROM', 'ACTIVE_TO', 'PREVIEW_PICTURE', 'DETAIL_PICTURE', 'PREVIEW_TEXT', 'DETAIL_TEXT', 'TIMESTAMP_X']);
while ($o = $r->GetNextElement(true, false)) {
    $f = $o->GetFields();
    echo "\nEL ", $f['ID'], ' [', $f['ACTIVE'], '] sort=', $f['SORT'], ' "', $f['NAME'], '" from=', $f['ACTIVE_FROM'], ' to=', $f['ACTIVE_TO'], ' ts=', $f['TIMESTAMP_X'], "\n";
    foreach (['PREVIEW_PICTURE', 'DETAIL_PICTURE'] as $k) if ($f[$k]) { $fl = CFile::GetFileArray($f[$k]); echo "  $k ", $f[$k], ' ', $fl['SRC'], ' ', $fl['WIDTH'], 'x', $fl['HEIGHT'], ' ', $fl['FILE_SIZE'], "\n"; }
    if (trim($f['PREVIEW_TEXT'])) echo '  PREVIEW_TEXT: ', mb_substr(trim($f['PREVIEW_TEXT']), 0, 200), "\n";
    if (trim($f['DETAIL_TEXT'])) echo '  DETAIL_TEXT: ', mb_substr(trim($f['DETAIL_TEXT']), 0, 200), "\n";
    foreach ($o->GetProperties() as $pr) {
        $v = $pr['VALUE'];
        if ($v === '' || $v === false || $v === null || $v === []) continue;
        echo '  ', $pr['CODE'], '=', json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
    }
}
// ИБ городов 15
echo "\n";
$r = CIBlockElement::GetList(['SORT' => 'ASC'], ['IBLOCK_ID' => 15], false, false, ['ID', 'NAME', 'CODE', 'ACTIVE']);
while ($x = $r->Fetch()) echo 'city ', $x['ID'], ' ', $x['NAME'], ' code=', $x['CODE'], ' [', $x['ACTIVE'], "]\n";
// настройки формы редактирования элемента (общие и по пользователям)
global $DB;
$q = $DB->Query("SELECT ID, USER_ID, COMMON, NAME, LENGTH(VALUE) L, VALUE FROM b_user_option WHERE CATEGORY='form' AND NAME IN ('form_element_4','form_section_4')");
while ($x = $q->Fetch()) echo "\nform opt ", $x['NAME'], ' user=', $x['USER_ID'], ' common=', $x['COMMON'], ' len=', $x['L'], "\n  ", mb_substr($x['VALUE'], 0, 1500), "\n";
// права инфоблока
echo "\nperms: ", json_encode(CIBlock::GetGroupPermissions(4)), "\n";
echo 'getCurrentCityInfo: ', function_exists('getCurrentCityInfo') ? json_encode(array_intersect_key((array)getCurrentCityInfo(), ['ID' => 1, 'NAME' => 1, 'CODE' => 1]), JSON_UNESCAPED_UNICODE) : 'no', "\n";
