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

    's3_bucket' => [
        'aws_access_key_id' => env('AWS_ACCESS_KEY_ID'),
        'aws_secret_access_key' => env('AWS_SECRET_ACCESS_KEY'),
        'aws_default_region' => env('AWS_DEFAULT_REGION'),
        'aws_bucket' => env('AWS_BUCKET'),
    ],

    'service' => [
        'id' => env('SERVICE_ID', 'easyget'),
        'kid' => env('SERVICE_KID', 'easyget-key-v1'),
        'private_key' => file_get_contents(env('SERVICE_PRIVKEY_PATH', storage_path('keys/easyget_private_key.pem'))),
        'public_key' => file_get_contents(env('SERVICE_PUBKEY_PATH', storage_path('keys/easyget_public_key.pem'))),
    ],

    'auth' => [
        'base_url' => env('AUTH_SERVICE_URL', 'http://localhost:8001'),
        'keys_url' => env('AUTH_SERVICE_URL', 'http://localhost:8001') . '/api/service/keys',
    ],

    'gateway' => [
        'url' => env('GATEWAY_SERVICE_URL', 'http://localhost:9000'),
        'token' => env('GATEWAY_SERVICE_TOKEN', 'gateway-service-token'),
        'service_instance_id' => env('SERVICE_INSTANCE_ID', 'default-instance-id'),
    ],

];
