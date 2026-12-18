<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Phone OTP verification
    |--------------------------------------------------------------------------
    |
    | One-time codes are hashed in the cache until they expire and delivered
    | through the BulkSMSDhaka OTP API (config/services.php). When the API key
    | is missing outside production the code is written to the log instead.
    | Debug codes are never exposed in production; other environments expose
    | them only when debug exposure is enabled.
    |
    */

    'length' => 6,
    'ttl_minutes' => 10,
    'resend_seconds' => 60,
    'max_attempts' => 5,
    'expose_in_debug' => (bool) env('OTP_EXPOSE_IN_DEBUG', env('APP_DEBUG', false)),

];
