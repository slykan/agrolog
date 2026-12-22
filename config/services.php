<?php

$firebaseCredentials = env('FIREBASE_CREDENTIALS', storage_path('app/private/firebase-service-account.json'));
$firebaseProjectId = env('FIREBASE_PROJECT_ID');
if (! $firebaseProjectId && is_readable($firebaseCredentials)) {
    // Only the public project ID goes into config cache; private key data remains in its file.
    $firebaseProjectId = json_decode(file_get_contents($firebaseCredentials), true)['project_id'] ?? null;
}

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

    // Pretraga adresa na karti. Ključ se vidi u pregledniku: smije imati samo Geocode (not stored) i ograničenje na domenu.
    'arcgis' => [
        'key' => env('ARCGIS_API_KEY'),
    ],

    'turnstile' => [
        'site_key' => env('CF_TURNSTILE_SITE_KEY'),
        'secret' => env('CF_TURNSTILE_SECRET'),
    ],

    'firebase' => [
        'project_id' => $firebaseProjectId,
        'credentials' => $firebaseCredentials,
    ],

    // Sign in with Apple: Services ID (web), bundle ID (iOS), .p8 ključ izvan gita
    'apple' => [
        'client_id' => env('APPLE_CLIENT_ID'),
        'bundle_id' => env('APPLE_BUNDLE_ID', 'app.agro-log.mobile'),
        'team_id' => env('APPLE_TEAM_ID'),
        'key_id' => env('APPLE_KEY_ID'),
        'key_path' => env('APPLE_KEY_PATH', storage_path('app/private/apple-signin.p8')),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    // Puls (puls.on-click.hr): statistika posjeta; s ključem ide preko /s/ na agro-log.app da je blokeri (Brave) ne zaustave
    'puls' => [
        'url' => env('PULS_URL', 'https://puls.on-click.hr'),
        'site' => env('PULS_SITE', 'xoezhr0zcs'),
        'key' => env('PULS_PROXY_KEY'),
        // tajni ključ stranice u Pulsu (Kod i postavke → ID posjetitelja): Puls njime potpisuje upit /s/podaci
        'veza_tajna' => env('PULS_VEZA_TAJNA'),
    ],


    // Copernicus Data Space (Sentinel-2 NDVI parcela)
    'cdse' => [
        'client_id' => env('CDSE_CLIENT_ID'),
        'client_secret' => env('CDSE_CLIENT_SECRET'),
    ],
];
