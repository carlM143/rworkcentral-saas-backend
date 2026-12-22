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

    /*
     * HitPay (website subscription checkout). Sandbox: dashboard.sandbox.hit-pay.com › Developers.
     * Sandbox accounts are Singapore businesses: QR Ph (qrph_netbank) and PH cards (card_cybersource)
     * cannot be simulated there, so sandbox uses paynow_online + card. Live PH: qrph_netbank + card_cybersource.
     */
    'hitpay' => [
        'api_key' => env('HITPAY_API_KEY'),
        'salt' => env('HITPAY_SALT'),
        'webhook_salt' => env('HITPAY_WEBHOOK_SALT'),
        'sandbox' => (bool) env('HITPAY_SANDBOX', true),
        'base_url' => env('HITPAY_SANDBOX', true) ? 'https://api.sandbox.hit-pay.com/v1' : 'https://api.hit-pay.com/v1',
        'currency' => env('HITPAY_CURRENCY', 'PHP'),
        'qr_method' => env('HITPAY_QR_METHOD', 'qrph_netbank'),
        'card_method' => env('HITPAY_CARD_METHOD', 'card_cybersource'),
        // Website (rworkcentral-super-admin) checkout page that HitPay sends the customer back to
        'website_url' => env('WEBSITE_URL', 'http://localhost:3001'),
    ],

];
