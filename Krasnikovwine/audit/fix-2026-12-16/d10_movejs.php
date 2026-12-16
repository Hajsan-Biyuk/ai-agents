<?php
// Скрипты в конец body (Битрикс переносит и встроенные, порядок сохраняется). Откат: move_js_to_body = N
echo 'move_js_to_body: было ', COption::GetOptionString('main', 'move_js_to_body', 'N');
COption::SetOptionString('main', 'move_js_to_body', 'Y');
echo ', стало ', COption::GetOptionString('main', 'move_js_to_body', 'N'), "\n";
