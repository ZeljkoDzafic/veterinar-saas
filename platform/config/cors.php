<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie', '/public/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => [
        'http://localhost:8000',
        'http://localhost:3000',
        'http://localhost:5173',
        'capacitor://localhost',
        'http://localhost',
    ],
    'allowed_origins_patterns' => [
        '^https://.*\.veterinar-saas\.example$',
    ],
    'allowed_headers' => ['*'],
    'exposed_headers' => ['Content-Disposition', 'X-RateLimit-Limit', 'X-RateLimit-Remaining'],
    'max_age' => 3600,
    'supports_credentials' => true,
];
