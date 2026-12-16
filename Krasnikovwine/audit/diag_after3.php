<?php
// Новые fuser после 14:50: сколько из них появились из-за счётчика просмотров товара. Только чтение.
$c = \Bitrix\Main\Application::getConnection();
foreach ($c->query("SELECT COUNT(*) n, SUM(EXISTS(SELECT 1 FROM b_catalog_viewed_product v WHERE v.FUSER_ID=f.ID)) viewed
  FROM b_sale_fuser f WHERE f.DATE_INSERT >= '2026-12-16 14:50:00'")->fetchAll() as $r) {
    echo "since 14:50 all | with viewed product: " . $r['n'] . " | " . $r['viewed'] . "\n";
}
foreach ($c->query("SELECT COUNT(*) n FROM b_sale_fuser WHERE DATE_INSERT >= NOW() - INTERVAL 30 MINUTE")->fetchAll() as $r) {
    echo "last 30 min: " . $r['n'] . "\n";
}
