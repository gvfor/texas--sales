<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'texas_api' => [
        'base_url' => env('TEXAS_API_BASE_URL', 'http://127.0.0.1:8000/api'),
        'token' => env('TEXAS_API_TOKEN'),
    ],

    'accounts_api' => [
        'base_url' => env('ACCOUNTS_API_BASE_URL', 'http://127.0.0.1:8001/api'),
        'key' => env('ACCOUNTS_API_KEY'),
    ],

    'ops_portal' => [
        'secret_key' => env('OPS_PORTAL_SECRET_KEY'),
    ],

    'staff_sync_key' => env('STAFF_SYNC_KEY'),

];
