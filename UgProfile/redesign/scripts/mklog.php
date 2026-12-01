<?php
$d = dirname($_SERVER["DOCUMENT_ROOT"])."/ugprofile-logs";
echo is_dir($d) ? "exists" : (mkdir($d, 0750) ? "created" : "FAIL"), " ", $d, " writable=", is_writable($d) ? "Y" : "N", "\n";
