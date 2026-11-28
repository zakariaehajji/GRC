<?php

$health = @file_get_contents('http://127.0.0.1:8001/api/v1/health');
echo "HEALTH: ".$health.PHP_EOL;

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

$login = @file_get_contents('http://127.0.0.1:8001/api/v1/auth/login', false, $ctx);
echo "LOGIN: ".substr((string) $login, 0, 400).PHP_EOL;
