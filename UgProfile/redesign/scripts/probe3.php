<?php
echo 'SM_VERSION ', SM_VERSION, "\n";
echo 'Composite\Page::deleteAll ', method_exists('\Bitrix\Main\Composite\Page', 'deleteAll') ? 'yes' : 'no', "\n";
echo 'StaticHtmlCache::deleteAll ', method_exists('\Bitrix\Main\Data\StaticHtmlCache', 'deleteAll') ? 'yes' : 'no', "\n";
$o = \Bitrix\Main\Composite\Helper::getOptions(); echo 'composite opts: ', json_encode(array_intersect_key($o, array_flip(['INCLUDE_MASK','EXCLUDE_MASK','EXCLUDE_PARAMS','IGNORED_PARAMETERS','STORAGE','NO_PARAMETERS','ONLY_PARAMETERS'])), JSON_UNESCAPED_UNICODE), "\n";
