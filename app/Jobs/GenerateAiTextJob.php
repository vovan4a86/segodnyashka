<?php

namespace App\Jobs;

use App\Models\AiText;
use App\Services\Fun\AiTextService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** Генерация одного ИИ-текста в фоне (Supervisor + queue:work). */
class GenerateAiTextJob implements ShouldQueue
{
    use Queueable;

    /**
     * Должен быть СТРОГО меньше retry_after очереди (по умолчанию 90 с для database),
     * иначе долгую задачу выдадут второму воркеру, и запрос к ИИ задвоится.
     * HTTP-таймаут клиента — OPENAI_TIMEOUT (40 с), так что 60 с хватает с запасом.
     */
    public int $timeout = 60;

    public function __construct(public int $aiTextId)
    {
    }

    public function tries(): int
    {
        return (int) config('openai.tries', 3);
    }

    /** Пауза между попытками: 10 с, потом 30 с. */
    public function backoff(): array
    {
        return [10, 30];
    }

    public function handle(AiTextService $service): void
    {
        $text = AiText::find($this->aiTextId);

        if (! $text) {
            return;
        }

        // Работаем только с записью, ожидающей генерации. Готовый ИИ-текст
        // (или офлайн, который никто не просил обновить) повторно не трогаем.
        if ($text->status !== AiText::PENDING) {
            return;
        }

        $text->increment('attempts');

        $service->generate($text);
    }

    /** Все попытки исчерпаны — подставляем офлайн-версию. */
    public function failed(Throwable $e): void
    {
        $text = AiText::find($this->aiTextId);

        // Если запись всё ещё ждёт результата — закрываем её офлайн-версией.
        if ($text && $text->status === AiText::PENDING) {
            app(AiTextService::class)->fallToOffline($text, $e->getMessage());
        }
    }
}
