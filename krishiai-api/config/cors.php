<?php

$frontendOrigin = rtrim((string) env('FRONTEND_URL', 'http://localhost:5173'), '/');

$extraOrigins = env('CORS_ALLOWED_ORIGINS', '');
$extraOrigins = is_array($extraOrigins) ? $extraOrigins : explode(',', $extraOrigins);

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    /*
     * The React SPA origin. Add more origins (staging, preview deployments)
     * with a comma separated CORS_ALLOWED_ORIGINS environment variable.
     */
    'allowed_origins' => collect([$frontendOrigin, ...$extraOrigins])
        ->map(fn (mixed $origin): string => trim(rtrim((string) $origin, '/')))
        ->filter()
        ->unique()
        ->values()
        ->all(),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
