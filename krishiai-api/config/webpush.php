<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Web Push (VAPID)
    |--------------------------------------------------------------------------
    |
    | The subject identifies the sender of push messages and the key pair
    | authenticates them with the browser push services. Generate a pair
    | once with Minishlink\WebPush\VAPID::createVapidKeys() and keep the
    | private key secret.
    |
    */

    'subject' => env('VAPID_SUBJECT', 'mailto:admin@krishiai.site'),

    'public_key' => env('VAPID_PUBLIC_KEY'),

    'private_key' => env('VAPID_PRIVATE_KEY'),

];
