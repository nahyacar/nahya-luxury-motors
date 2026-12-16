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

    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
    ],

    'twilio' => [
        'sid' => env('TWILIO_ACCOUNT_SID'),
        'token' => env('TWILIO_AUTH_TOKEN'),
        'from' => env('TWILIO_FROM'),
    ],

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'advisor' => [
        'api_key' => env('ADVISOR_API_KEY'),
        'base_url' => env('ADVISOR_BASE_URL', 'https://api.openai.com/v1'),
        'model' => env('ADVISOR_MODEL', 'gpt-4o-mini'),
    ],

    'vehicle_lookup' => [
        'base_url' => env('VEHICLE_LOOKUP_BASE_URL', 'https://data.gov.il/api/3/action'),
        'timeout' => (int) env('VEHICLE_LOOKUP_TIMEOUT', 15),
        'cache_ttl' => (int) env('VEHICLE_LOOKUP_CACHE_TTL', 21600),
        'resources' => [
            'vehicles' => env('VEHICLE_LOOKUP_RESOURCE_VEHICLES', '053cea08-09bc-40ec-8f7a-156f0677aff3'),
            'history' => env('VEHICLE_LOOKUP_RESOURCE_HISTORY', '56063a99-8a3e-4ff4-912e-5966c0279bad'),
            'ownership' => env('VEHICLE_LOOKUP_RESOURCE_OWNERSHIP', 'bb2355dc-9ec7-4f06-9c3f-3344672171da'),
            'specs' => env('VEHICLE_LOOKUP_RESOURCE_SPECS', '142afde2-6228-49f9-8a29-9b6c3a0cbe40'),
        ],
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
