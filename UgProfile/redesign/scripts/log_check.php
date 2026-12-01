<?php
echo "LOG_FILENAME=", defined('LOG_FILENAME') ? LOG_FILENAME : '-', "\n";
$d = dirname(LOG_FILENAME); echo "dir exists=", is_dir($d) ? 'Y' : 'N', " writable=", is_writable($d) ? 'Y' : 'N', "\n";
if (is_dir($d)) foreach (array_slice(scandir($d), -10) as $f) echo "  ", $f, "\n";
$r = $GLOBALS['DB']->Query("SELECT TIMESTAMP_X, AUDIT_TYPE_ID, LEFT(DESCRIPTION,200) D FROM b_event_log WHERE AUDIT_TYPE_ID IN ('ugp_recaptcha','telegram') ORDER BY ID DESC LIMIT 5");
while ($x = $r->Fetch()) echo "eventlog ", implode(' | ', $x), "\n";
