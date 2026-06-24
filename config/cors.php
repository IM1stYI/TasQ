<?php

// config/cors.php
// Wajib ada agar Flutter bisa memanggil API Laravel tanpa error CORS.
// Letakkan file ini di: TasQ/config/cors.php

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    // Development: izinkan semua origin
    // Production: ganti dengan ['https://domain-anda.com']
    'allowed_origins' => ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // false karena Flutter pakai Bearer Token, bukan cookie session
    'supports_credentials' => false,
];
