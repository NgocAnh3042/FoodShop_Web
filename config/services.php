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

    'firebase' => [
        'api_key' => env('VITE_FIREBASE_API_KEY'),
        'auth_domain' => env('VITE_FIREBASE_AUTH_DOMAIN', 'dacs3-anchin-go.firebaseapp.com'),
        'project_id' => env('VITE_FIREBASE_PROJECT_ID', 'dacs3-anchin-go'),
        'app_id' => env('VITE_FIREBASE_APP_ID'),
    ],

    // Kết nối tới REST API Spring Boot dùng chung với app di động
    'shop_api' => [
        'base_url' => rtrim((string) env('API_BASE_URL', 'http://127.0.0.1:8080/api'), '/'),
        'timeout' => (int) env('API_TIMEOUT', 15),
        'auth_timeout' => (int) env('API_AUTH_TIMEOUT', 60),
    ],

    // Dịch vụ tìm kiếm & giải mã tọa độ OpenStreetMap Nominatim qua proxy Laravel
    'nominatim' => [
        'base_url' => rtrim((string) env('NOMINATIM_BASE_URL', 'https://nominatim.openstreetmap.org'), '/'),
        'user_agent' => (string) env('NOMINATIM_USER_AGENT', 'FoodHubWeb/1.0 (+https://foodhub.local; contact@foodhub.local)'),
    ],

];
