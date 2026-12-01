<?php
$root = $_SERVER['DOCUMENT_ROOT'];
foreach (['/include', '/local/templates/profile', '/calculator_test', '/calculator', '/personal', '/local/tools'] as $d) {
	if (!is_dir($root.$d)) continue;
	foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.$d, FilesystemIterator::SKIP_DOTS)) as $f) {
		if (!preg_match('/\.(php|html|js)$/', $f) || strpos($f, '/libs/') !== false || strpos($f, '/img/') !== false) continue;
		foreach (file($f) as $i => $l) if (mb_stripos($l, 'обработк') !== false && (mb_stripos($l, 'персональн') !== false || mb_stripos($l, 'согласи') !== false)) echo substr($f, strlen($root)), ':', $i+1, ': ', mb_substr(trim(strip_tags($l, '<a>')), 0, 260), "\n";
	}
}
$p = dirname($root); echo "parent=", $p, " writable=", is_writable($p) ? 'Y' : 'N', "\n";
