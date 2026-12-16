<?php
// Объединение и .min-версии CSS/JS. Откат: опции = N, вернуть template_styles.min.css из копии
$root = $_SERVER['DOCUMENT_ROOT'];
$bdir = $root . '/bitrix/php_interface/include/kw_speed_backup_20261216/d6';
if (!is_dir($bdir) && !mkdir($bdir, 0755, true)) exit("нет папки копий\n");
$min = $root . '/bitrix/templates/eshop_bootstrap_v4/template_styles.min.css';
if (is_file($min)) {
    // .min на 770 дней старше template_styles.css: с use_minified_assets сайт взял бы старые стили
    if (!copy($min, $bdir . '/template_styles.min.css') || !unlink($min)) exit("СТОП: не убрал устаревший template_styles.min.css\n");
    echo "template_styles.min.css убран (копия в d6)\n";
}
foreach (['use_minified_assets', 'optimize_css_files', 'optimize_js_files'] as $o) {
    echo $o, ': было ', COption::GetOptionString('main', $o, 'N');
    COption::SetOptionString('main', $o, 'Y');
    echo ', стало ', COption::GetOptionString('main', $o, 'N'), "\n";
}
