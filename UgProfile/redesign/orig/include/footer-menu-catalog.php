<ul class="footer__nav">
<?
CModule::IncludeModule("iblock");

$section_list = CIBlockSection::GetList(
  ["sort" => "ASC"],
  ['IBLOCK_ID' => CATALOG, 'GLOBAL_ACTIVE' => 'Y', 'ACTIVE' => 'Y', 'SECTION_ID' => 0],
  false,
  ['NAME','SECTION_PAGE_URL']
);

while ($section = $section_list->GetNext()) {
  $name = (string)$section['NAME'];
  $url  = (string)$section['SECTION_PAGE_URL'];

  $title = 'Купить ' . $name . ' в Ростове-на-Дону';
?>
  <li>
    <a href="<?=htmlspecialcharsbx($url)?>"
       title="<?=htmlspecialcharsbx($title)?>">
      <?=htmlspecialcharsbx($name)?>
    </a>
  </li>
<? } ?>
</ul>
