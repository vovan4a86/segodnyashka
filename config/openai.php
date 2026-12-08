<?php

return [

    // OpenAI-совместимый endpoint (через посредника NetAngels).
    // Адрес — до /v1 включительно, без завершающего слэша.
    'base_url' => rtrim((string) env('OPENAI_BASE_URL', 'https://ai.netangels.cloud/v1'), '/'),

    'api_key' => env('OPENAI_API_KEY'),

    'model' => env('OPENAI_MODEL', 'qwen3.7-plus'),

    'timeout' => (int) env('OPENAI_TIMEOUT', 40),

    'temperature' => (float) env('OPENAI_TEMPERATURE', 0.8),

    // С запасом: у Qwen в «мыслящем» режиме часть токенов уходит на рассуждения.
    'max_tokens' => (int) env('OPENAI_MAX_TOKENS', 600),

    /*
     * Параметр Qwen enable_thinking=false отключает «рассуждения» (быстрее и дешевле).
     * Он НЕ входит в стандарт OpenAI: не каждый посредник его принимает.
     * Если запросы падают с 400/422 — поставьте OPENAI_DISABLE_THINKING=false.
     */
    'disable_thinking' => filter_var(env('OPENAI_DISABLE_THINKING', true), FILTER_VALIDATE_BOOLEAN),

    // Очередь для генерации и число попыток.
    'queue' => env('OPENAI_QUEUE', 'default'),
    'tries' => 3,

    // Сколько секунд ждать «зависшую» генерацию, прежде чем считать её сбойной.
    'stale_after' => 180,

    // Лимит ИИ-запросов на пользователя в сутки (защита бюджета).
    'daily_limit_per_user' => (int) env('OPENAI_DAILY_LIMIT', 30),
];
