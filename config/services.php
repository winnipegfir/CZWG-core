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
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    'sparkpost' => [
        'secret' => env('SPARKPOST_SECRET'),
        'guzzle' => [
            'verify' => true,
            'decode_content' => true,
        ],
        'options' => [
            'open_tracking' => false,
            'click_tracking' => false,
            'transactional' => true,
        ],
    ],
    'checkwx' => [
        'key' => env('AIRPORT_API_KEY'),
    ],

    'vatsim_bookings' => [
        'url'     => 'https://atc-bookings.vatsim.net/api',
        'key'     => env('VATSIM_BOOKING_KEY'),
        'callsign_prefix' => 'CZ',
    ],

    'discord' => [
        'token' => env('DISCORD_BOT_TOKEN'),
        'client_id' => env('DISCORD_KEY'),
        'client_secret' => env('DISCORD_SECRET'),
        'redirect' => env('DISCORD_REDIRECT_URI'),
        'redirect_join' => env('DISCORD_REDIRECT_URI_JOIN'),
        'training_webhook' => env('DISCORD_TRAINING_WEBHOOK'),
        'academy_grading_webhook' => env('DISCORD_ACADEMY_GRADING_WEBHOOK'),
    ],
];
