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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],


    'mercadopago' => [
        'access_token' => env('MERCADOPAGO_ACCESS_TOKEN'),
        'public_key' => env('MERCADOPAGO_PUBLIC_KEY'),
        'moneda' => env('MERCADOPAGO_MONEDA', 'ARS'),
        'url_retorno' => rtrim(env('MERCADOPAGO_URL_RETORNO', env('FRONTEND_URL', 'http://localhost:3000')), '/'),
        'url_webhook' => env('MERCADOPAGO_URL_WEBHOOK'),
        'auto_return' => env('MERCADOPAGO_AUTO_RETURN', true),

        'modo' => env('MERCADOPAGO_MODO', 'real'),
        'usar_sandbox' => env('MERCADOPAGO_USAR_SANDBOX', false),
        'user_id' => env('MERCADOPAGO_USER_ID'),
        'caja' => env('MERCADOPAGO_CAJA'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
    ],

];
