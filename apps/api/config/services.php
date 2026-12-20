<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Site public Next.js : purge du cache après une modification dans « Mon site ».
    'sites' => [
        'revalidate_url' => env('SITES_REVALIDATE_URL'),
        'revalidate_secret' => env('SITES_REVALIDATE_SECRET'),
        // Sous-domaine attribué à chaque cabinet : {slug}.{base_domain}
        'base_domain' => env('SITES_BASE_DOMAIN', 'tabibpro.localhost'),
    ],

    // Contact des patients. « manual » (défaut) : liste d'appels, sans frais. « cloud » : envois automatiques par Meta. « log » : simulation.
    'whatsapp' => [
        'driver' => env('WHATSAPP_DRIVER', 'manual'),
        'token' => env('WHATSAPP_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'app_secret' => env('WHATSAPP_APP_SECRET'),
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),
        'api_version' => env('WHATSAPP_API_VERSION', 'v23.0'),
    ],

];
