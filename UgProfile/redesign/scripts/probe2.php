<?php
echo file_get_contents($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/askaron.settings/classes/general/settings.php');
echo "\n----- edit (grep)\n";
foreach (file($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/askaron.settings/admin/askaron_settings_edit.php') as $i => $l) if (preg_match('/Update|Event|Clear|Cache|submenu|ExecuteEvents/i', $l)) echo $i+1, ': ', $l;
