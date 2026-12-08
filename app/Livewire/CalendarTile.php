<?php

namespace App\Livewire;

use App\Services\HabitService;
use App\Services\UserClock;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Reactive;
use Livewire\Component;

/**
 * Плитка календаря: месячная сетка (на телефоне — недельная полоса с раскрытием),
 * индикаторы выполнения привычек по дням, выбор дня.
 */
class CalendarTile extends Component
{
    /** Выбранный день (ГГГГ-ММ-ДД). Реактивно приходит из Dashboard (в т.ч. при «Назад» в браузере). */
    #[Reactive]
    public string $date;

    /** Первый день показанного месяца. Листается независимо от выбранного дня. */
    #[Locked]
    public string $month = '';

    /** Дата, для которой месяц уже синхронизирован (отличие от $date = смена снаружи). */
    #[Locked]
    public string $syncedDate = '';

    /** Раскрыта ли полная сетка на узком экране. */
    public bool $expanded = false;

    public function mount(UserClock $clock): void
    {
        $this->month = $clock->parse($this->date)->startOfMonth()->toDateString();
    }

    public function select(string $date, UserClock $clock): void
    {
        $parsed = $clock->parse($date);

        $this->syncedDate = $parsed->toDateString();
        $this->month = $parsed->startOfMonth()->toDateString();

        $this->dispatch('date-selected', date: $parsed->toDateString());
    }

    public function prevMonth(): void
    {
        $this->shiftMonth(-1);
    }

    public function nextMonth(): void
    {
        $this->shiftMonth(1);
    }

    public function goToday(UserClock $clock): void
    {
        $this->select($clock->today()->toDateString(), $clock);
    }

    public function toggleExpanded(): void
    {
        $this->expanded = ! $this->expanded;
    }

    /** Привычки изменились — перерисовать индикаторы (данные берём из БД в render). */
    #[On('habits-changed')]
    public function refresh(): void
    {
    }

    private function shiftMonth(int $delta): void
    {
        $new = CarbonImmutable::parse($this->month)->addMonths($delta);

        $clock = app(UserClock::class);
        $today = $clock->today();

        // Рамки навигации совпадают с UserClock::parse().
        if ($new->lt($today->subYears(5)->startOfMonth()) || $new->gt($today->addYear()->endOfMonth())) {
            return;
        }

        $this->month = $new->startOfMonth()->toDateString();
    }

    public function render(UserClock $clock, HabitService $habits): View
    {
        // Дата сменилась снаружи (браузерная «Назад», ссылка) — показываем её месяц.
        if ($this->syncedDate !== $this->date) {
            $this->month = $clock->parse($this->date)->startOfMonth()->toDateString();
            $this->syncedDate = $this->date;
        }

        $user = auth()->user();
        $today = $clock->today();
        $selected = $clock->parse($this->date);
        $monthStart = CarbonImmutable::parse($this->month, $clock->timezone());

        // Сетка с понедельника, 6 недель максимум.
        $gridStart = $monthStart->startOfWeek(CarbonImmutable::MONDAY);
        $gridEnd = $monthStart->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);

        $summary = $habits->monthSummary($user, $monthStart, $gridStart, $gridEnd);

        $weeks = [];
        $week = [];

        for ($d = $gridStart; $d->lte($gridEnd); $d = $d->addDay()) {
            $iso = $d->toDateString();
            $info = $summary[$iso] ?? null;

            $week[] = [
                'date' => $iso,
                'day' => $d->day,
                'in_month' => $d->month === $monthStart->month,
                'is_today' => $d->isSameDay($today),
                'is_selected' => $d->isSameDay($selected),
                'is_future' => $d->gt($today),
                'done' => $info['done'] ?? 0,
                'total' => $info['total'] ?? 0,
                'ratio' => $info && $info['total'] > 0 ? $info['done'] / $info['total'] : null,
            ];

            if (count($week) === 7) {
                $weeks[] = $week;
                $week = [];
            }
        }

        // Неделя, содержащая выбранный день — для компактного вида на телефоне.
        $selectedWeekIndex = 0;
        foreach ($weeks as $i => $w) {
            foreach ($w as $cell) {
                if ($cell['is_selected']) {
                    $selectedWeekIndex = $i;
                }
            }
        }

        return view('livewire.calendar-tile', [
            'weeks' => $weeks,
            'selectedWeekIndex' => $selectedWeekIndex,
            'monthTitle' => mb_convert_case($monthStart->translatedFormat('LLLL Y'), MB_CASE_TITLE, 'UTF-8'),
            'selectedTitle' => $selected->translatedFormat('l, j F Y'),
            'isToday' => $selected->isSameDay($today),
            'weekdays' => ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'],
        ]);
    }
}
