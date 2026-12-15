<?php

$rawOrigins = (string) env('FRONTEND_URL', env('CLIENT_URL', 'http://localhost:5173'));

$configuredOrigins = array_map(
    static fn (string $origin): string => rtrim(trim($origin), '/'),
    explode(',', $rawOrigins)
);

$allowedOrigins = array_values(array_unique(array_filter(
    array_merge(
        $configuredOrigins,
        env('APP_ENV', 'production') !== 'production'
            ? ['http://localhost:5173', 'http://127.0.0.1:5173']
            : []
    ),
    static fn (string $origin): bool => $origin !== '' && $origin !== '*'
)));

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => $allowedOrigins,

    'allowed_origins_patterns' => env('APP_ENV', 'production') === 'local'
        ? ['#^https?://(localhost|127\.0\.0\.1)(:\d+)?$#']
        : [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,

];
