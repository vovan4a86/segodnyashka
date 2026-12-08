<?php

namespace App\Services;

use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Операции с привычками и их отметками.
 * Модель данных: запись в habit_logs = «сделано», её отсутствие = «не сделано».
 */
class HabitService
{
    public function __construct(private readonly UserClock $clock)
    {
    }

    /**
     * Привычки, существующие на указанный день (активные и начатые не позже этого дня),
     * с признаком выполнения.
     *
     * @return Collection<int, Habit>  у каждой модели выставлен атрибут is_done
     */
    public function forDay(User $user, CarbonImmutable $date): Collection
    {
        $habits = $user->habits()
            ->active()
            ->whereDate('starts_on', '<=', $date->toDateString())
            ->orderBy('id')
            ->get();

        $doneIds = HabitLog::whereIn('habit_id', $habits->pluck('id'))
            ->whereDate('date', $date->toDateString())
            ->pluck('habit_id')
            ->all();

        return $habits->each(fn (Habit $h) => $h->setAttribute('is_done', in_array($h->id, $doneIds, true)));
    }

    /**
     * Переключает отметку. Возвращает новое состояние (true = сделано).
     *
     * @throws InvalidArgumentException  для будущих дней и дней до начала привычки
     */
    public function toggle(User $user, int $habitId, CarbonImmutable $date): bool
    {
        $habit = $user->habits()->active()->findOrFail($habitId);

        if ($this->clock->isFuture($date, $user)) {
            throw new InvalidArgumentException('Отмечать привычки можно только за сегодня и прошлые дни.');
        }

        if ($date->lt($habit->starts_on->startOfDay())) {
            throw new InvalidArgumentException('Привычка ещё не была начата в этот день.');
        }

        $log = HabitLog::where('habit_id', $habit->id)->whereDate('date', $date->toDateString())->first();

        if ($log) {
            $log->delete();

            return false;
        }

        HabitLog::create(['habit_id' => $habit->id, 'date' => $date->toDateString()]);

        return true;
    }

    public function create(User $user, string $title, string $emoji, string $color, ?CarbonImmutable $startsOn = null): Habit
    {
        if ($user->habits()->active()->count() >= config('segodnyashka.max_habits')) {
            throw new InvalidArgumentException('Достигнут лимит привычек: '.config('segodnyashka.max_habits').'. Архивируйте ненужные.');
        }

        return $user->habits()->create([
            'title' => $title,
            'emoji' => $emoji,
            'color' => $color,
            'starts_on' => ($startsOn ?? $this->clock->today($user))->toDateString(),
        ]);
    }

    public function archive(User $user, int $habitId): void
    {
        $user->habits()->active()->findOrFail($habitId)->update(['archived_at' => now()]);
    }

    public function restore(User $user, int $habitId): void
    {
        $user->habits()->whereNotNull('archived_at')->findOrFail($habitId)->update(['archived_at' => null]);
    }

    /**
     * Сводка по дням месяца для календаря:
     * ['2026-03-05' => ['done' => 2, 'total' => 3], ...].
     * Считается двумя запросами на весь месяц, а не по дню.
     *
     * @return array<string, array{done:int,total:int}>
     */
    public function monthSummary(User $user, CarbonImmutable $monthStart, CarbonImmutable $rangeFrom, CarbonImmutable $rangeTo): array
    {
        $habits = $user->habits()->active()
            ->whereDate('starts_on', '<=', $rangeTo->toDateString())
            ->get(['id', 'starts_on']);

        if ($habits->isEmpty()) {
            return [];
        }

        $logs = HabitLog::whereIn('habit_id', $habits->pluck('id'))
            ->whereBetween('date', [$rangeFrom->toDateString(), $rangeTo->toDateString()])
            ->get(['habit_id', 'date'])
            ->groupBy(fn ($l) => $l->date->toDateString());

        $result = [];
        $today = $this->clock->today($user);

        for ($d = $rangeFrom; $d->lte($rangeTo); $d = $d->addDay()) {
            if ($d->gt($today)) {
                break; // для будущего прогресс не считаем
            }

            $total = $habits->filter(fn ($h) => $h->starts_on->startOfDay()->lte($d))->count();

            if ($total === 0) {
                continue;
            }

            $key = $d->toDateString();
            $done = isset($logs[$key]) ? $logs[$key]->pluck('habit_id')->unique()->count() : 0;
            $result[$key] = ['done' => min($done, $total), 'total' => $total];
        }

        return $result;
    }
}
