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
    'gigachat' => [
        'auth_key'   => env('GIGACHAT_AUTH_KEY'), // Base64 ключ авторизации из Sber Studio
        'scope'      => env('GIGACHAT_SCOPE', 'GIGACHAT_API_PERS'),
        'model'      => env('GIGACHAT_MODEL', 'GigaChat-2'),
        'oauth_url'  => env('GIGACHAT_OAUTH_URL', 'https://ngw.devices.sberbank.ru:9443/api/v2/oauth'),
        'api_url'    => env('GIGACHAT_API_URL', 'https://gigachat.devices.sberbank.ru/api/v1/chat/completions'),
        'max_tokens' => (int) env('GIGACHAT_MAX_TOKENS', 3500),
        'verify_ssl' => filter_var(env('GIGACHAT_VERIFY_SSL', false), FILTER_VALIDATE_BOOLEAN),
    ],

    'yookassa' => [
        'mode'       => env('YOOKASSA_MODE', 'auto'), // auto, yookassa, mock
        'shop_id'    => env('YOOKASSA_SHOP_ID', '1540156'),
        'secret_key' => env('YOOKASSA_SECRET_KEY'),
        'api_url'    => env('YOOKASSA_API_URL', 'https://api.yookassa.ru/v3'),
    ],

];
