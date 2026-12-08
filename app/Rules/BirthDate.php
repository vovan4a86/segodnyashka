<?php

namespace App\Rules;

use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Throwable;

/**
 * Проверка даты рождения: формат ГГГГ-ММ-ДД, существующая дата,
 * не в будущем, возраст от 18 до 120 лет.
 */
class BirthDate implements ValidationRule
{
    public const MIN_AGE = 18;
    public const MAX_AGE = 120;

    public function __construct(private readonly string $timezone = 'Europe/Moscow')
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            $fail('Укажите дату рождения в формате ДД.ММ.ГГГГ.');

            return;
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value, $this->timezone);
            $errors = Carbon::getLastErrors();
        } catch (Throwable) {
            $fail('Такой даты не существует.');

            return;
        }

        // createFromFormat «переносит» 31 февраля на март — ловим это.
        $hasErrors = is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0);

        if ($hasErrors || $date === null || $date->format('Y-m-d') !== $value) {
            $fail('Такой даты не существует.');

            return;
        }

        $today = Carbon::today($this->timezone);

        if ($date->greaterThan($today)) {
            $fail('Дата рождения не может быть в будущем.');

            return;
        }

        $age = $date->diffInYears($today);

        if ($age < self::MIN_AGE) {
            $fail('Сервис доступен пользователям от '.self::MIN_AGE.' лет.');

            return;
        }

        if ($age > self::MAX_AGE) {
            $fail('Проверьте год рождения: возраст не может превышать '.self::MAX_AGE.' лет.');
        }
    }
}
