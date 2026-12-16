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

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Chatbot AI Providers (Nova AI Assistant)
    |--------------------------------------------------------------------------
    | 3 Gemini API key + 2 OpenRouter API key. Keys are tried in order per
    | provider and fall back automatically when one fails or hits a limit.
    */
    'ai' => [
        'provider_order' => env('AI_PROVIDER_ORDER', 'gemini,openrouter'),
        'total_timeout' => (int) env('AI_TOTAL_TIMEOUT', 45),
        'max_page_documents' => (int) env('AI_MAX_PAGE_DOCUMENTS', 2),
    ],

    'gemini' => [
        'keys' => array_values(array_filter(array_map('trim', [
            env('GEMINI_API_KEY_1', ''),
            env('GEMINI_API_KEY_2', ''),
            env('GEMINI_API_KEY_3', ''),
            env('GEMINI_API_KEY', ''),
        ]))),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'fallback_models' => array_values(array_filter(array_map('trim', explode(',', (string) env('GEMINI_FALLBACK_MODELS', 'gemini-2.0-flash,gemini-2.5-flash-lite'))))),
        'endpoint' => env('GEMINI_ENDPOINT', 'https://generativelanguage.googleapis.com/v1beta/models'),
    ],

    'openrouter' => [
        'keys' => array_values(array_filter(array_map('trim', [
            env('OPENROUTER_API_KEY_1', ''),
            env('OPENROUTER_API_KEY_2', ''),
        ]))),
        'model' => env('OPENROUTER_MODEL', 'openrouter/free'),
        'fallback_models' => array_values(array_filter(array_map('trim', explode(',', (string) env('OPENROUTER_FALLBACK_MODELS', 'meta-llama/llama-3.3-70b-instruct:free,google/gemma-3-27b-it:free'))))),
        'endpoint' => env('OPENROUTER_ENDPOINT', 'https://openrouter.ai/api/v1/chat/completions'),
        'site_url' => env('OPENROUTER_SITE_URL', env('APP_URL', 'http://localhost')),
        'app_name' => env('OPENROUTER_APP_NAME', env('APP_NAME', 'Nova')),
    ],

];
