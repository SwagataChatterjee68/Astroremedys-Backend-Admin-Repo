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
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    'firebase' => [
        'apiKey' => "AIzaSyAyiZi-oi6QilI2X-7hNcCgtbmRT2WLAhs",
        'authDomain' => "astroway-diploy.firebaseapp.com",
        'databaseURL' => "https://astroway-diploy-default-rtdb.firebaseio.com",
        'projectId' => "astroway-diploy",
        'storageBucket' => "astroway-diploy.appspot.com",
        'messagingSenderId' => "381086206621",
        'appId' => "1:381086206621:android:4bdb41c9c9a0716b32e274",
        'measurementId' => "G-XRMVXVM9M7",

        // FCM HTTP v1 (server side) — used by App\Services\FCMService.
        // Project ID falls back to the service account's project_id when unset.
        'fcm_project_id' => env('FIREBASE_PROJECT_ID'),
        // Service account JSON (raw or base64) for hosts without the credentials file; used before the file.
        'fcm_credentials_json' => env('FIREBASE_CREDENTIALS_JSON'),
        'fcm_credentials' => env('FIREBASE_CREDENTIALS', storage_path('firebase-service-account.json')),
    ],
    'zego' => [
    'appID' => env('ZEGO_APP_ID'),
    'serverSecret' => env('ZEGO_SERVER_SECRET'),
    ],
    'agora' => [
    'app_id' => env('AGORA_APP_ID'),
    'certificate' => env('AGORA_APP_CERTIFICATE'),
    'expiry' => env('AGORA_TOKEN_EXPIRY', 3600),
],
    'jyotisham' => [
        'base_url' => env('JYOTISHAM_API_BASE_URL', 'https://api.jyotishamastroapi.com/api'),
        'timeout' => env('JYOTISHAM_API_TIMEOUT', 3),
        'api_key' => env('JYOTISHAM_API_KEY'),
    ],
];
