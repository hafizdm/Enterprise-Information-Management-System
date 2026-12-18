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

    'microsoft_graph' => [
        'tenant_id' => env('MAIL_TENANT_ID'),
        'client_id' => env('MAIL_CLIENT_ID'),
        'client_secret' => env('MAIL_CLIENT_SECRET'),
    ],

    'travel' => [
        'vendor_mailbox' => env('MAIL_VENDOR_ADDRESS', 'mia@rapidinfrastruktur.com'),
        'vendor_sender_name' => env('MAIL_VENDOR_NAME', 'HR/GA Head Office - PT Rapid Infrastruktur Indonesia'),
        'ho_mailbox' => env('MAIL_VENDOR_ADDRESS', 'mia@rapidinfrastruktur.com'),
        'ho_sender_name' => env('MAIL_VENDOR_NAME', 'HR/GA Head Office - PT Rapid Infrastruktur Indonesia'),
    ],

    'notification' => [
        'mailbox' => env('MAIL_NOTIFICATION_ADDRESS', 'eims-notification@rapidinfrastruktur.com'),
        'sender_name' => env('MAIL_NOTIFICATION_NAME', 'EIMS Notification'),
    ],

];
