<?php
$http = new \Bitrix\Main\Web\HttpClient(['socketTimeout' => 5, 'streamTimeout' => 5]);
$raw = $http->post('https://www.google.com/recaptcha/api/siteverify', ['secret' => 'x', 'response' => 'x']);
echo "siteverify status=", $http->getStatus(), " body=", is_string($raw) ? preg_replace('/\s+/', ' ', $raw) : var_export($raw, true), "\n";
