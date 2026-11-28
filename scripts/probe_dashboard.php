<?php

$ctx = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\nAccept: application/json\r\n",
        'content' => json_encode([
            'email' => 'consultant@grc.local',
            'password' => 'ChangeMe!Consult123',
            'device_name' => 'web',
        ]),
        'ignore_errors' => true,
    ],
]);

$login = json_decode((string) file_get_contents('http://127.0.0.1:8001/api/v1/auth/login', false, $ctx), true);
$token = $login['token'] ?? null;
echo "TOKEN: ".($token ? 'ok' : 'missing').PHP_EOL;

$ctx2 = stream_context_create([
    'http' => [
        'method' => 'GET',
        'header' => "Accept: application/json\r\nAuthorization: Bearer {$token}\r\n",
        'ignore_errors' => true,
    ],
]);

$dash = (string) file_get_contents('http://127.0.0.1:8001/api/v1/dashboard/overview', false, $ctx2);
echo "HEADERS:\n".implode("\n", $http_response_header ?? []).PHP_EOL;
echo "BODY:\n".substr($dash, 0, 2000).PHP_EOL;

$viaProxy = (string) file_get_contents('http://127.0.0.1:5173/api/v1/dashboard/overview', false, $ctx2);
echo "PROXY BODY:\n".substr($viaProxy, 0, 500).PHP_EOL;
