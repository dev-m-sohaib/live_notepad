<?php
return [
    'db' => [
        'host' => 'localhost',
        'dbname' => 'noteintel',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4'
    ],
    'jwt_secret' => '',
    'rate_limit' => [
        'requests' => 100,
        'window' => 3600
    ],
    'ai' => [
        'provider' => 'gemini',
        'openai_api_key' => '',
        'gemini_api_key' => '', // <--- PUT YOUR GEMINI KEY HERE!
        'anthropic_api_key' => ''
    ]
];
