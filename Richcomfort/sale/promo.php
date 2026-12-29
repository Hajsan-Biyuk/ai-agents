<?php
// Акция «+11 пунктов к скидке» (список цен и надписей — redesign/site/…/rc/promo.php).
// python3 -I Richcomfort/tools/admin_php.py Richcomfort/sale/promo.php MODE=dry|on|off END="11.01.2027 20:00:00"
// on — включить и поставить агент возврата на END; off — вернуть сразу и снять агент; dry — только показать.
global $DB;
require_once $_SERVER["DOCUMENT_ROOT"] . "/local/templates/.default/rc/promo.php";
\Bitrix\Main\Loader::includeModule("iblock");
$mode = "{{MODE}}";
$end = "{{END}}" === "{" . "{END}}" ? RC_PROMO_END : "{{END}}";
$agent = '(require_once $_SERVER["DOCUMENT_ROOT"] . "/local/templates/.default/rc/promo.php") ? rc_promo_set(false) : "";';

if ($mode === "on" || $mode === "off") {
    CAgent::RemoveAgent($agent, "main");
    $log = [];
    rc_promo_set($mode === "on", $log);
    echo implode("\n", $log), "\n";
    if ($mode === "on") {
        // не периодический, без первого запуска «сейчас»
        $id = CAgent::AddAgent($agent, "main", "N", 86400, $end, "Y", $end);
        echo $id ? "агент возврата {$id} на {$end}\n" : "ОШИБКА: агент возврата не создан\n";
    }
}
foreach (rc_promo_pairs() as [$ib, $id, $code, $was, $now]) {
    $x = CIBlockElement::GetList([], ["IBLOCK_ID" => $ib, "ID" => $id], false, false, ["ID", "IBLOCK_ID", "NAME", "PREVIEW_TEXT"])->GetNextElement();
    $cur = in_array($code, ["NAME", "PREVIEW_TEXT"], true) ? $x->GetFields()["~" . $code] : $x->GetProperty($code)["~VALUE"];
    $cur = implode(" | ", (array) $cur);
    echo str_contains($cur, $was) ? "БЫЛО " : (str_contains($cur, $now) ? "АКЦИЯ" : "??   "), " {$ib}/{$id} {$code}: {$was} → {$now}\n";
}
$r = $DB->Query("SELECT ID, ACTIVE, NEXT_EXEC FROM b_agent WHERE NAME LIKE '%rc_promo_set%'");
while ($a = $r->Fetch()) {
    echo "агент ", json_encode($a), "\n";
}
