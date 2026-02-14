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

    'resend' => [
        'key' => env('RESEND_KEY'),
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

    // Asaas (Hosted payment links)
    'asaas' => [
        // Secret API key from Asaas dashboard
        'api_key' => env('ASAAS_API_KEY'),
        // Base URL, defaults to production API
        'base_url' => env('ASAAS_BASE_URL', 'https://api.asaas.com'),
        // Optional webhook verification secret (shared secret approach)
        'webhook_secret' => env('ASAAS_WEBHOOK_SECRET'),
        // SSL verification: true (default) | false (disable, for local dev) | path to cacert bundle
        // e.g. ASAAS_VERIFY=false  or ASAAS_VERIFY=/path/to/cacert.pem
        'verify' => env('ASAAS_VERIFY', true),
        // Default customer ID for invoices linked to leads (doesn't have company_id)
        // Used when creating payment links for lead-based invoices
        'default_customer_id' => env('ASAAS_DEFAULT_CUSTOMER_ID'),
    ],

    // Mercado Pago (Transparent Checkout with PIX)
    'mercadopago' => [
        'access_token' => env('MERCADOPAGO_ACCESS_TOKEN'),
        'user_id' => env('MERCADOPAGO_USER_ID'),
        'pos_id' => env('MERCADOPAGO_POS_ID'),
        'sandbox' => env('MERCADOPAGO_SANDBOX', false),
        'webhook_secret' => env('MERCADOPAGO_WEBHOOK_SECRET'),
    ],

];
