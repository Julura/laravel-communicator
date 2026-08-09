<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Communicator microservice (sndng.co.za)
    |--------------------------------------------------------------------------
    |
    | When enabled, notifications routed through the "communicator" /
    | "communicator-sms" channels are sent via this internal API instead of
    | Laravel's default mailer. When disabled, notification classes built
    | with this package (or your own via() logic) should fall back to
    | Laravel's normal channels (e.g. 'mail').
    |
    */

    'enabled' => filter_var(env('COMMUNICATOR_ENABLED', false), FILTER_VALIDATE_BOOL),

    'url' => rtrim((string) env('COMMUNICATOR_URL', 'https://sndng.co.za'), '/'),

    'token' => env('COMMUNICATOR_API_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | HTTP timeout (seconds)
    |--------------------------------------------------------------------------
    */

    'timeout' => (int) env('COMMUNICATOR_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | Default SMS sender id
    |--------------------------------------------------------------------------
    |
    | Optional. Communicator falls back to its own configured sender id when
    | this is omitted, so you only need to set it if you want to override
    | that default from this application.
    |
    */

    'sms_sender_id' => env('COMMUNICATOR_SMS_SENDER_ID'),

];
