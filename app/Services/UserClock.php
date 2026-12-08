<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;

/**
 * «Сегодня» и разбор дат — всегда по часовому поясу пользователя.
 */
class UserClock
{
    public function timezone(?User $user = null): string
    {
        $user ??= auth()->user();

        return $user?->ensureProfile()->timezone ?: config('segodnyashka.default_timezone');
    }

    public function today(?User $user = null): CarbonImmutable
    {
        return CarbonImmutable::today($this->timezone($user));
    }

    /**
     * Безопасно разбирает дату из URL (?date=ГГГГ-ММ-ДД).
     * Мусор, несуществующие и слишком далёкие даты заменяются на сегодня.
     */
    public function parse(?string $value, ?User $user = null): CarbonImmutable
    {
        $today = $this->today($user);

        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $today;
        }

        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value, $this->timezone($user));

        if ($date === false || $date->format('Y-m-d') !== $value) {
            return $today;
        }

        // Разумные рамки навигации: 5 лет назад — 1 год вперёд.
        if ($date->lt($today->subYears(5)) || $date->gt($today->addYear())) {
            return $today;
        }

        return $date;
    }

    public function isFuture(CarbonImmutable|Carbon $date, ?User $user = null): bool
    {
        return $date->startOfDay()->gt($this->today($user));
    }
}
