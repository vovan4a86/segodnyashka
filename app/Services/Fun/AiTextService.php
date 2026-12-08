<?php

namespace App\Services\Fun;

use App\Enums\ZodiacSign;
use App\Jobs\GenerateAiTextJob;
use App\Models\AiText;
use App\Support\RuDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

/**
 * Жизненный цикл гороскопа и «установки дня».
 *
 *  нет записи ──запрос──▶ pending ──job──▶ ready (source=ai)
 *                                   └─сбой после всех попыток─▶ ready (source=offline)
 *  offline ──«Повторить»──▶ pending ──▶ ready (ai) | снова offline
 *
 * Текст общий для всех пользователей одного знака на одну дату (экономия токенов),
 * поэтому в нём нет ничего личного.
 */
class AiTextService
{
    public const MAX_LEN = [
        AiText::KIND_HOROSCOPE => 420,
        AiText::KIND_SETTING => 160,
    ];

    public function __construct(
        private readonly OpenAiClient $client,
        private readonly Prompts $prompts,
        private readonly TextSafety $safety,
        private readonly OfflineTexts $offline,
    ) {
    }

    /**
     * Возвращает текущее состояние текста; при необходимости запускает генерацию.
     * Не блокирует запрос: тяжёлая работа — в очереди.
     */
    public function get(string $kind, ZodiacSign $sign, CarbonImmutable $date, ?int $userId = null, bool $allowAi = true): AiText
    {
        $text = AiText::where(['kind' => $kind, 'sign' => $sign->value])
            ->whereDate('date', $date->toDateString())
            ->first();

        if ($text) {
            return $this->heal($text, $sign, $date);
        }

        // Платный ИИ — только когда это разрешено вызывающим (сегодняшний день).
        // Для остальных дней создаём офлайн-версию: она бесплатна и детерминирована.
        if (! $allowAi) {
            return $this->createOffline($kind, $sign, $date, 'ИИ используется только для сегодняшнего дня');
        }

        return $this->start($kind, $sign, $date, $userId);
    }

    /** «Попробовать ещё раз» — только для офлайн-версии и не чаще раза в минуту. */
    public function retry(string $kind, ZodiacSign $sign, CarbonImmutable $date, int $userId): AiText
    {
        $text = AiText::where(['kind' => $kind, 'sign' => $sign->value])
            ->whereDate('date', $date->toDateString())
            ->first();

        // Готовый ИИ-текст и текст в процессе не трогаем.
        if (! $text || ($text->status === AiText::READY && ! $text->isOffline())
            || $text->status === AiText::PENDING) {
            return $text ?? $this->start($kind, $sign, $date, $userId);
        }

        $key = "ai-retry:{$userId}:{$kind}";
        if (RateLimiter::tooManyAttempts($key, 1)) {
            throw new RuntimeException('Повторить можно через минуту.');
        }
        RateLimiter::hit($key, 60);

        $this->guardDailyLimit($userId);

        $text->update([
            'status' => AiText::PENDING,
            'attempts' => 0,
            'error' => null,
            'started_at' => now(),
        ]);

        $this->dispatch($text);

        return $text->fresh();
    }

    /** Сама генерация. Вызывается из GenerateAiTextJob. */
    public function generate(AiText $text): void
    {
        $sign = ZodiacSign::from($text->sign);
        $date = CarbonImmutable::parse($text->date);
        $dateRu = RuDate::full($date);

        $user = $text->kind === AiText::KIND_HOROSCOPE
            ? $this->prompts->horoscope($sign, $dateRu)
            : $this->prompts->setting($sign, $dateRu);

        $raw = $this->client->chat([
            ['role' => 'system', 'content' => $this->prompts->system()],
            ['role' => 'user', 'content' => $user],
        ]);

        $checked = $this->safety->check($raw, self::MAX_LEN[$text->kind] ?? 400);

        if (! $checked['ok']) {
            throw new RuntimeException('Ответ ИИ отклонён: '.$checked['reason']);
        }

        $text->update([
            'status' => AiText::READY,
            'source' => AiText::SOURCE_AI,
            'content' => $checked['text'],
            'error' => null,
        ]);
    }

    /** Все попытки исчерпаны — подставляем офлайн-версию, чтобы плитка не осталась пустой. */
    public function fallToOffline(AiText $text, string $reason): void
    {
        $sign = ZodiacSign::from($text->sign);
        $date = CarbonImmutable::parse($text->date);

        $content = $text->kind === AiText::KIND_HOROSCOPE
            ? $this->offline->horoscope($sign, $date)
            : $this->offline->setting($sign, $date);

        $text->update([
            'status' => AiText::READY,
            'source' => AiText::SOURCE_OFFLINE,
            'content' => $content,
            'error' => mb_substr($reason, 0, 250),
        ]);
    }

    // ------------------------------------------------------------------

    private function start(string $kind, ZodiacSign $sign, CarbonImmutable $date, ?int $userId): AiText
    {
        // ИИ не настроен — сразу офлайн, очередь не нужна.
        if (! $this->client->isConfigured()) {
            return $this->createOffline($kind, $sign, $date, 'ИИ не настроен');
        }

        // Лимит бюджета: при превышении сразу показываем офлайн-версию.
        try {
            if ($userId !== null) {
                $this->guardDailyLimit($userId);
            }
        } catch (RuntimeException $e) {
            return $this->createOffline($kind, $sign, $date, $e->getMessage());
        }

        try {
            // Уникальный ключ (kind, sign, date) защищает от гонки двух пользователей.
            $text = AiText::firstOrCreate(
                ['kind' => $kind, 'sign' => $sign->value, 'date' => $date->toDateString()],
                ['status' => AiText::PENDING, 'source' => AiText::SOURCE_AI, 'started_at' => now()],
            );
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            $text = AiText::where(['kind' => $kind, 'sign' => $sign->value])->whereDate('date', $date->toDateString())->firstOrFail();

            return $text;
        }

        if ($text->wasRecentlyCreated) {
            $this->dispatch($text);
        }

        return $text;
    }

    private function createOffline(string $kind, ZodiacSign $sign, CarbonImmutable $date, string $reason): AiText
    {
        $text = AiText::firstOrCreate(
            ['kind' => $kind, 'sign' => $sign->value, 'date' => $date->toDateString()],
            ['status' => AiText::PENDING, 'source' => AiText::SOURCE_OFFLINE],
        );

        if ($text->status !== AiText::READY) {
            $this->fallToOffline($text, $reason);
        }

        return $text->fresh();
    }

    /** Зависший pending (воркер не запущен / упал) → офлайн. */
    private function heal(AiText $text, ZodiacSign $sign, CarbonImmutable $date): AiText
    {
        if ($text->status === AiText::PENDING) {
            $started = $text->started_at ?? $text->created_at;

            if ($started && $started->diffInSeconds(now(), true) > (int) config('openai.stale_after', 180)) {
                $this->fallToOffline($text, 'Генерация не завершилась вовремя (проверьте, запущен ли queue:work).');

                return $text->fresh();
            }
        }

        // Запись «failed» из старых версий — тоже превращаем в офлайн.
        if ($text->status === AiText::FAILED) {
            $this->fallToOffline($text, (string) $text->error);

            return $text->fresh();
        }

        return $text;
    }

    private function dispatch(AiText $text): void
    {
        $queue = config('queue.default');

        if ($queue === 'sync') {
            // Без воркера: после ответа браузеру, чтобы страница не зависала на ИИ.
            GenerateAiTextJob::dispatchAfterResponse($text->id);
        } else {
            GenerateAiTextJob::dispatch($text->id)->onQueue(config('openai.queue'));
        }
    }

    private function guardDailyLimit(int $userId): void
    {
        $limit = (int) config('openai.daily_limit_per_user', 30);
        $key = 'ai-daily:'.$userId.':'.now()->toDateString();

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            throw new RuntimeException('Дневной лимит ИИ-запросов исчерпан.');
        }

        RateLimiter::hit($key, 86400);
    }
}
