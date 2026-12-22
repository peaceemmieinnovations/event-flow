<?php

return [

    'paystack' => [
        'secret_key' => env('PAYSTACK_SECRET_KEY'),
        'public_key' => env('PAYSTACK_PUBLIC_KEY'),
        'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
    ],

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

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect_uri' => env('GOOGLE_REDIRECT_URI'),
    ],

    // AI event planner free providers (server-side only, all optional;
    // template plan works with none). See docs/AI-PLANNER.md.
    'gemini' => ['key' => env('GEMINI_API_KEY'), 'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite')],
    'groq' => ['key' => env('GROQ_API_KEY'), 'model' => env('GROQ_MODEL', 'openai/gpt-oss-120b')],
    'openrouter' => ['key' => env('OPENROUTER_API_KEY'), 'model' => env('OPENROUTER_MODEL', 'openrouter/free')],
    // Optional: your own Lovable Cloud edge function URL + its shared
    // secret. Not a Lovable project LOVABLE_API_KEY (that stays in Lovable).
    'lovable' => [
        'endpoint' => env('LOVABLE_AI_ENDPOINT'),
        'key' => env('LOVABLE_AI_SECRET'),
        'model' => env('LOVABLE_AI_MODEL', 'google/gemini-3.5-flash-lite'),
    ],

    'crypto' => ['webhook_secret'=>env('CRYPTO_WEBHOOK_SECRET'),'addresses'=>['usdt_tron'=>env('CRYPTO_USDT_TRON_ADDRESS'),'usdt_ethereum'=>env('CRYPTO_USDT_ETH_ADDRESS'),'usdc_ethereum'=>env('CRYPTO_USDC_ETH_ADDRESS'),'btc_bitcoin'=>env('CRYPTO_BTC_ADDRESS'),'eth_ethereum'=>env('CRYPTO_ETH_ADDRESS')],'rates'=>['usdt'=>(float)env('CRYPTO_USDT_RATE',1),'usdc'=>(float)env('CRYPTO_USDC_RATE',1),'btc'=>(float)env('CRYPTO_BTC_RATE',0),'eth'=>(float)env('CRYPTO_ETH_RATE',0)]],
    'apple_wallet' => ['pass_type_id'=>env('APPLE_WALLET_PASS_TYPE_ID'),'certificate_path'=>env('APPLE_WALLET_CERTIFICATE_PATH')],
    'google_wallet' => ['issuer_id'=>env('GOOGLE_WALLET_ISSUER_ID')],
    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
