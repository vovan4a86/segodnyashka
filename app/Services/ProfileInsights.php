<?php

namespace App\Services;

use App\Enums\ZodiacSign;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Возраст, знак зодиака и ближайший день рождения.
 * Все расчёты — по часовому поясу пользователя.
 */
class ProfileInsights
{
    public function age(CarbonInterface $birthDate, string $timezone): int
    {
        return (int) $birthDate->copy()->startOfDay()->diffInYears(Carbon::today($timezone));
    }

    public function sign(CarbonInterface $birthDate): ZodiacSign
    {
        return ZodiacSign::fromDate($birthDate);
    }

    /** Сколько дней до ближайшего дня рождения (0 — сегодня). */
    public function daysToBirthday(CarbonInterface $birthDate, string $timezone): int
    {
        $today = Carbon::today($timezone);
        $next = $this->birthdayInYear($birthDate, $today->year, $timezone);

        if ($next->lt($today)) {
            $next = $this->birthdayInYear($birthDate, $today->year + 1, $timezone);
        }

        return (int) $today->diffInDays($next);
    }

    /** 29 февраля в невисокосный год переносим на 28 февраля. */
    private function birthdayInYear(CarbonInterface $birthDate, int $year, string $timezone): Carbon
    {
        $day = $birthDate->day;

        if ($birthDate->month === 2 && $day === 29 && ! Carbon::create($year)->isLeapYear()) {
            $day = 28;
        }

        return Carbon::create($year, $birthDate->month, $day, 0, 0, 0, $timezone);
    }

    /** Русское склонение: plural(21, 'год', 'года', 'лет') => «год». */
    public function plural(int $n, string $one, string $few, string $many): string
    {
        $mod100 = abs($n) % 100;
        $mod10 = abs($n) % 10;

        if ($mod100 >= 11 && $mod100 <= 14) {
            return $many;
        }

        return match (true) {
            $mod10 === 1 => $one,
            $mod10 >= 2 && $mod10 <= 4 => $few,
            default => $many,
        };
    }

    /** «33 года» / «21 год» / «45 лет». */
    public function ageLabel(int $age): string
    {
        return $age.' '.$this->plural($age, 'год', 'года', 'лет');
    }

    /** «1 день» / «3 дня» / «11 дней». */
    public function daysLabel(int $days): string
    {
        return $days.' '.$this->plural($days, 'день', 'дня', 'дней');
    }
}
