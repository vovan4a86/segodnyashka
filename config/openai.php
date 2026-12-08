<?php

return [

    // Официальный OpenAI-совместимый endpoint (через посредника NetAngels).
    // Пример: https://api.example.com/v1  — без завершающего слэша.
    'base_url' => rtrim((string) env('OPENAI_BASE_URL', 'https://api.openai.com/v1'), '/'),

    'api_key' => env('OPENAI_API_KEY'),

    'model' => env('OPENAI_MODEL', 'qwen3.7-plus'),

    'timeout' => (int) env('OPENAI_TIMEOUT', 40),

    'temperature' => (float) env('OPENAI_TEMPERATURE', 0.8),

    'max_tokens' => (int) env('OPENAI_MAX_TOKENS', 400),

    // Очередь для генерации и число попыток.
    'queue' => env('OPENAI_QUEUE', 'default'),
    'tries' => 3,
];
