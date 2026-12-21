<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Astro AI Chat Provider Order & Reliability Settings
    |--------------------------------------------------------------------------
    |
    | AstrologyAPI is the primary provider for every AI Chat question.
    | AiChatService always tries it first (these values cannot turn that off);
    | Gemini/OpenAI are fallbacks only and never answer chart/calculation questions.
    */
    'primary_provider' => env('AI_CHAT_PRIMARY_PROVIDER', 'astrologyapi'),

    'astrologyapi' => [
        'enabled' => (bool) env('ASTROLOGY_API_CHAT_ENABLED', true),
        'endpoint' => env('ASTROLOGY_API_CHAT_URL', 'https://json-chat.astrologyapi.com/api/chat'),
        'timeout' => (int) env('AI_CHAT_TIMEOUT_SECONDS', 30),
    ],

    'gemini' => [
        'models' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'GEMINI_MODELS',
            'gemini-2.5-flash,gemini-2.0-flash,gemini-flash-latest'
        ))))),
        'timeout' => (int) env('AI_CHAT_TIMEOUT_SECONDS', 35),
        'temperature' => 0.65,
        'thinking_budget' => 0,
    ],

    'openai' => [
        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'timeout' => (int) env('AI_CHAT_TIMEOUT_SECONDS', 35),
        'temperature' => 0.6,
    ],

    /*
    |--------------------------------------------------------------------------
    | Output Token Limits by Question Type & Safe Continuation
    |--------------------------------------------------------------------------
    */
    'token_limits' => [
        'greeting' => 250,
        'short_qa' => 650,
        'detailed' => 1600,
        'continuation' => 800,
    ],

    'max_continuations' => 1,
];

