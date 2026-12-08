<?php

namespace App\Services;

use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * История и статистика привычек: серии, проценты, тепловая карта.
 */
class HabitStats
{
    public function __construct(private readonly UserClock $clock)
    {
    }

    /**
     * Статистика одной привычки.
     *
     * @return array{
     *   current_streak:int, best_streak:int, total_done:int,
     *   done_7:int, days_7:int, done_30:int, days_30:int,
     *   percent_30:int, grid: array<int, array{date:string, done:bool, active:bool, future:bool}>
     * }
     */
    public function forHabit(User $user, Habit $habit, int $gridDays = 84): array
    {
        $today = $this->clock->today($user);
        $start = $habit->starts_on->toImmutable()->startOfDay();

        $doneDates = HabitLog::where('habit_id', $habit->id)
            ->pluck('date')
            ->map(fn ($d) => $d->toDateString())
            ->flip();

        // --- серии ---
        // Текущая серия: считаем назад от сегодня. Если сегодня ещё не отмечено —
        // серия не прерывается, пока не закончился день: начинаем со вчера.
        $cursor = $doneDates->has($today->toDateString()) ? $today : $today->subDay();
        $current = 0;

        while ($cursor->gte($start) && $doneDates->has($cursor->toDateString())) {
            $current++;
            $cursor = $cursor->subDay();
        }

        // Лучшая серия: проход по отсортированным датам.
        $best = 0;
        $run = 0;
        $prev = null;

        foreach ($doneDates->keys()->sort()->values() as $iso) {
            $d = CarbonImmutable::parse($iso);
            $run = ($prev && $prev->addDay()->isSameDay($d)) ? $run + 1 : 1;
            $best = max($best, $run);
            $prev = $d;
        }

        // --- окна 7 и 30 дней (не раньше старта привычки) ---
        [$done7, $days7] = $this->window($doneDates, $start, $today, 7);
        [$done30, $days30] = $this->window($doneDates, $start, $today, 30);

        // --- тепловая карта ---
        $grid = [];
        $from = $today->subDays($gridDays - 1);

        for ($d = $from; $d->lte($today); $d = $d->addDay()) {
            $iso = $d->toDateString();
            $grid[] = [
                'date' => $iso,
                'done' => $doneDates->has($iso),
                'active' => $d->gte($start),
                'future' => false,
            ];
        }

        return [
            'current_streak' => $current,
            'best_streak' => $best,
            'total_done' => $doneDates->count(),
            'done_7' => $done7,
            'days_7' => $days7,
            'done_30' => $done30,
            'days_30' => $days30,
            'percent_30' => $days30 > 0 ? (int) round($done30 / $days30 * 100) : 0,
            'grid' => $grid,
        ];
    }

    /** @return array{0:int,1:int} [выполнено, дней в окне] */
    private function window($doneDates, CarbonImmutable $start, CarbonImmutable $today, int $days): array
    {
        $from = $today->subDays($days - 1);

        if ($from->lt($start)) {
            $from = $start;
        }

        if ($from->gt($today)) {
            return [0, 0];
        }

        $total = (int) $from->diffInDays($today) + 1;
        $done = 0;

        for ($d = $from; $d->lte($today); $d = $d->addDay()) {
            if ($doneDates->has($d->toDateString())) {
                $done++;
            }
        }

        return [$done, $total];
    }
}
