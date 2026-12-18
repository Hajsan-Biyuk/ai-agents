<?php
// Пересборка карты сайта (SEO → Настройки карты №1) тем же Generator, что и в админке.
// python3 -I Richcomfort/tools/admin_php.py Richcomfort/tools/sitemap_regen.php MODE=dry|run
// dry — только список адресов раздела «файлы» с новыми исключениями, ничего не пишет.
use Bitrix\Seo\Sitemap\Generator;
use Bitrix\Seo\Sitemap\Job;
use Bitrix\Seo\Sitemap\Type\Step;
use Bitrix\Seo\SitemapTable;

\Bitrix\Main\Loader::includeModule("seo");
$ID = 1;
$mode = "{{MODE}}";
// Демо Аспро (noindex), поиск, служебные include и «Спасибо» — не для поиска.
$exclude = ["/company/partners", "/search", "/include", "/spasibo"];

$sm = SitemapTable::getById($ID)->fetch();
if (!$sm || $sm["SITE_ID"] !== "s1") {
    exit("STOP: нет карты $ID\n");
}
$set = unserialize($sm["SETTINGS"], ["allowed_classes" => false]);
echo "settings b64 до правки: ", base64_encode($sm["SETTINGS"]), "\n";
foreach ($exclude as $d) {
    $set["DIR"][$d] = "N";
}

// Холостой обход как в Generator::processDirectory.
$queue = ["/"];
$urls = [];
while ($queue) {
    foreach (
        \CSeoUtils::getDirStructure(
            $set["logical"] == "Y",
            "s1",
            array_shift($queue),
        )
        as $d
    ) {
        $k = "/" . ltrim($d["DATA"]["ABS_PATH"], "/");
        if ($d["TYPE"] == "F") {
            if (
                (!isset($set["FILE"][$k]) || $set["FILE"][$k] == "Y") &&
                preg_match($set["FILE_MASK_REGEXP"], $d["FILE"])
            ) {
                $urls[] = preg_replace("~/index\.php$~", "/", $k);
            }
        } elseif (!isset($set["DIR"][$k]) || $set["DIR"][$k] == "Y") {
            $queue[] = $k;
        }
    }
}
sort($urls);
echo "files: ", implode(" ", $urls), "\nTOTAL ", count($urls), "\n";
if ($mode !== "run") {
    exit("dry-run, ничего не записано\n");
}
if (Job::findJob($ID)) {
    exit("STOP: уже идёт фоновая пересборка карты $ID\n");
}

$robots = $_SERVER["DOCUMENT_ROOT"] . "/robots.txt";
$robotsWas = file_get_contents($robots);
$res = SitemapTable::update($ID, ["SETTINGS" => serialize($set)]);
if (!$res->isSuccess()) {
    exit(
        "STOP: настройки не сохранены: " .
            implode("; ", $res->getErrorMessages()) .
            "\n"
    );
}

$step = Step::getFirstStep();
$state = [];
$t = microtime(true);
while ($step < Step::STEPS[Step::STEP_INDEX]) {
    $g = (new Generator($ID))->init($step, $state);
    if (!$g->run()) {
        exit(
            "STOP: генератор упал на шаге $step: " .
                $g->getStatusMessage() .
                "\n"
        );
    }
    $step = $g->getStep();
    $state = $g->getState();
    if (microtime(true) - $t > 90) {
        exit(
            "STOP: дольше 90 с, шаг $step — дожать из админки (SEO → Карта сайта → Запустить)\n"
        );
    }
}
clearstatcache();
if (file_get_contents($robots) !== $robotsWas) {
    file_put_contents($robots, $robotsWas);
    echo "robots.txt был изменён генератором — возвращён как был\n";
}
echo "xml: ", implode(" ", $state["XML_FILES"] ?? []), "\n";
printf("DONE за %.1f с\n", microtime(true) - $t);
