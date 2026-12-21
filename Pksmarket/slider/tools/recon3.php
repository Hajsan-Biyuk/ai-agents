<?php
// Значения свойств слайдов ИБ 4 + isMobile() (только чтение)
CModule::IncludeModule('iblock');
$r = CIBlockElement::GetList(['ACTIVE' => 'DESC', 'SORT' => 'ASC', 'ID' => 'ASC'], ['IBLOCK_ID' => 4], false, false, ['ID', 'IBLOCK_ID', 'NAME', 'ACTIVE', 'SORT', 'CODE', 'IBLOCK_SECTION_ID']);
while ($o = $r->GetNextElement(true, false)) {
    $f = $o->GetFields();
    echo 'EL ', $f['ID'], ' [', $f['ACTIVE'], '] sort=', $f['SORT'], ' code=', $f['CODE'], ' sect=', $f['IBLOCK_SECTION_ID'], ' "', $f['NAME'], '"', "\n";
    foreach ($o->GetProperties() as $pr) {
        $v = $pr['VALUE'];
        if ($v === '' || $v === false || $v === null || $v === []) continue;
        if ($pr['PROPERTY_TYPE'] === 'F') { $fl = CFile::GetFileArray($v); $v = $v . ' ' . $fl['SRC'] . ' ' . $fl['WIDTH'] . 'x' . $fl['HEIGHT'] . ' ' . round($fl['FILE_SIZE'] / 1024) . 'K'; }
        echo '  ', $pr['CODE'], '=', is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $v, "\n";
    }
}
$fn = new ReflectionFunction('isMobile');
echo "\nisMobile: ", $fn->getFileName(), ':', $fn->getStartLine(), "\n";
$src = file($fn->getFileName());
echo implode('', array_slice($src, $fn->getStartLine() - 1, $fn->getEndLine() - $fn->getStartLine() + 1));
$fn = new ReflectionFunction('getCurrentCityInfo');
echo "\ngetCurrentCityInfo: ", $fn->getFileName(), ':', $fn->getStartLine(), "\n";
$src = file($fn->getFileName());
echo implode('', array_slice($src, $fn->getStartLine() - 1, min(40, $fn->getEndLine() - $fn->getStartLine() + 1)));
// кто ещё использует ИБ 4 и класс billbord__main
$d = $_SERVER['DOCUMENT_ROOT'];
foreach (['/include/main-section-billbord.php', '/include/sales-billbord.php', '/include/section-delivery-billbord.php'] as $f) {
    $c = file_get_contents($d . $f);
    echo "\n== $f: IBLOCK 4? ", preg_match('/"IBLOCK_ID"\s*=>\s*"?4"?/', $c) ? 'Y' : 'N', ' main_slider? ', strpos($c, 'main_slider') !== false ? 'Y' : 'N', "\n";
}
