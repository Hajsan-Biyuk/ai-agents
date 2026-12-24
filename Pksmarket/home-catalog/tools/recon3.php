<?php
// Разведка 3 (только чтение): разделы 1 уровня каталога и UF_SHOW_MAIN
CModule::IncludeModule('iblock');
echo 'CATALOG=', CATALOG, "\n";
$r = CUserTypeEntity::GetList([], ['ENTITY_ID' => 'IBLOCK_' . CATALOG . '_SECTION']);
while ($u = $r->Fetch()) echo 'UF ', $u['ID'], ' ', $u['FIELD_NAME'], ' ', $u['USER_TYPE_ID'], ' multiple=', $u['MULTIPLE'], "\n";
$s = CIBlockSection::GetList(['SORT' => 'ASC'], ['IBLOCK_ID' => CATALOG, 'SECTION_ID' => 0], true, ['ID', 'NAME', 'ACTIVE', 'SORT', 'PICTURE', 'TIMESTAMP_X', 'MODIFIED_BY', 'UF_*']);
while ($x = $s->Fetch()) {
  echo $x['ID'], ' | ', $x['NAME'], ' | act=', $x['ACTIVE'], ' | SHOW_MAIN=', var_export($x['UF_SHOW_MAIN'] ?? null, true), ' | UF_SORT=', var_export($x['UF_SORT'] ?? null, true),
    ' | pic=', $x['PICTURE'] ? CFile::GetPath($x['PICTURE']) : '-', ' | cnt=', $x['ELEMENT_CNT'], ' | mod ', $x['TIMESTAMP_X'], ' by ', $x['MODIFIED_BY'], "\n";
}
