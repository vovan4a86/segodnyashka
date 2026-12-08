<?php

namespace App\Services\Fun;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Минимальный клиент chat/completions для OpenAI-совместимого endpoint.
 * Без SDK: меньше зависимостей, понятнее ошибки.
 */
class OpenAiClient
{
    public function isConfigured(): bool
    {
        return filled(config('openai.api_key')) && filled(config('openai.base_url'));
    }

    /**
     * @param  array<int, array{role:string, content:string}>  $messages
     *
     * @throws RuntimeException  с человекочитаемым сообщением
     */
    public function chat(array $messages, ?int $maxTokens = null): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('ИИ не настроен (нет OPENAI_API_KEY).');
        }

        $payload = [
            'model' => config('openai.model'),
            'messages' => $messages,
            'temperature' => config('openai.temperature'),
            'max_tokens' => $maxTokens ?? config('openai.max_tokens'),
        ];

        if (config('openai.disable_thinking')) {
            $payload['enable_thinking'] = false;
        }

        try {
            $response = Http::withToken((string) config('openai.api_key'))
                ->acceptJson()
                ->asJson()
                ->timeout((int) config('openai.timeout'))
                ->connectTimeout(10)
                ->post(config('openai.base_url').'/chat/completions', $payload);
        } catch (\Throwable $e) {
            throw new RuntimeException('Нет связи с ИИ-сервисом.', 0, $e);
        }

        if ($response->status() === 429) {
            throw new RuntimeException('ИИ-сервис перегружен или исчерпан лимит.');
        }

        if ($response->status() === 401 || $response->status() === 403) {
            throw new RuntimeException('ИИ-сервис отклонил ключ доступа.');
        }

        if (! $response->successful()) {
            // Тело ответа в сообщение не включаем (может содержать лишнее), но пишем в лог.
            logger()->warning('OpenAI endpoint error', [
                'status' => $response->status(),
                'body' => mb_substr($response->body(), 0, 500),
            ]);

            throw new RuntimeException('ИИ-сервис вернул ошибку '.$response->status().'.');
        }

        $text = (string) data_get($response->json(), 'choices.0.message.content', '');

        return $this->clean($text);
    }

    /** Убирает блоки рассуждений <think>…</think> и лишние кавычки/пробелы. */
    public function clean(string $text): string
    {
        $text = preg_replace('#<think>.*?</think>#su', '', $text) ?? $text;
        // Незакрытый <think> (ответ оборвался) — выбрасываем всё от него.
        $text = preg_replace('#<think>.*$#su', '', $text) ?? $text;

        return trim($text, " \t\n\r\0\x0B\"«»");
    }
}
