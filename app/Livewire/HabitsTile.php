<?php

namespace App\Livewire;

use App\Models\Habit;
use App\Services\HabitService;
use App\Services\HabitStats;
use App\Services\UserClock;
use App\Support\RuDate;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Reactive;
use Livewire\Component;

/**
 * Плитка привычек: отметки на выбранный день, создание/редактирование/архив,
 * история (серии, проценты, тепловая карта).
 */
class HabitsTile extends Component
{
    /** Выбранный день (ГГГГ-ММ-ДД). Реактивно приходит из Dashboard. */
    #[Reactive]
    public string $date;

    // Форма (создание и редактирование)
    public bool $formOpen = false;
    public ?int $editingId = null;
    public string $title = '';
    public string $emoji = '✅';
    public string $color = 'emerald';

    // История
    public ?int $statsHabitId = null;

    // Архив
    public bool $showArchive = false;

    public const COLORS = [
        'emerald' => 'Зелёный',
        'sky' => 'Голубой',
        'violet' => 'Фиолетовый',
        'amber' => 'Янтарный',
        'rose' => 'Розовый',
        'teal' => 'Бирюзовый',
    ];

    public const EMOJIS = ['✅', '💧', '🏃', '📖', '🧘', '🥗', '😴', '💪', '🎨', '🎸', '🧹', '💊', '🚭', '✍️', '🌿', '🐕'];

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:2', 'max:120'],
            'emoji' => ['required', 'string', 'max:16'],
            'color' => ['required', 'in:'.implode(',', array_keys(self::COLORS))],
        ];
    }

    protected function messages(): array
    {
        return [
            'title.required' => 'Введите название привычки.',
            'title.min' => 'Название слишком короткое — минимум 2 символа.',
            'title.max' => 'Название — не длиннее 120 символов.',
            'color.in' => 'Выберите цвет из списка.',
        ];
    }

    private function day()
    {
        return app(UserClock::class)->parse($this->date);
    }

    #[Computed]
    public function isFuture(): bool
    {
        return app(UserClock::class)->isFuture($this->day());
    }

    #[Computed]
    public function habits()
    {
        return app(HabitService::class)->forDay(auth()->user(), $this->day());
    }

    #[Computed]
    public function archived()
    {
        return auth()->user()->habits()->whereNotNull('archived_at')->orderByDesc('archived_at')->get();
    }

    #[Computed]
    public function stats(): ?array
    {
        if (! $this->statsHabitId) {
            return null;
        }

        $habit = auth()->user()->habits()->find($this->statsHabitId);

        return $habit ? ['habit' => $habit] + app(HabitStats::class)->forHabit(auth()->user(), $habit) : null;
    }

    public function toggle(int $habitId, HabitService $service): void
    {
        try {
            $service->toggle(auth()->user(), $habitId, $this->day());
        } catch (InvalidArgumentException $e) {
            $this->addError('toggle', $e->getMessage());

            return;
        }

        $this->resetErrorBag('toggle');
        unset($this->habits, $this->stats);

        $this->dispatch('habits-changed');
    }

    public function openCreate(): void
    {
        $this->reset('editingId', 'title');
        $this->emoji = '✅';
        $this->color = 'emerald';
        $this->resetValidation();
        $this->formOpen = true;
    }

    public function openEdit(int $habitId): void
    {
        $habit = auth()->user()->habits()->active()->findOrFail($habitId);

        $this->editingId = $habit->id;
        $this->title = $habit->title;
        $this->emoji = $habit->emoji ?: '✅';
        $this->color = $habit->color;
        $this->resetValidation();
        $this->formOpen = true;
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->reset('editingId', 'title');
        $this->resetValidation();
    }

    public function pickEmoji(string $emoji): void
    {
        if (in_array($emoji, self::EMOJIS, true)) {
            $this->emoji = $emoji;
        }
    }

    public function save(HabitService $service): void
    {
        $this->title = trim($this->title);
        $this->validate();

        $user = auth()->user();

        try {
            if ($this->editingId) {
                $user->habits()->active()->findOrFail($this->editingId)->update([
                    'title' => $this->title,
                    'emoji' => $this->emoji,
                    'color' => $this->color,
                ]);
                $message = 'Привычка обновлена';
            } else {
                // Новая привычка начинается с выбранного дня, если он не в будущем,
                // иначе — с сегодняшнего. Так её можно сразу отметить «задним числом».
                $start = $this->isFuture ? app(UserClock::class)->today() : $this->day();
                $service->create($user, $this->title, $this->emoji, $this->color, $start);
                $message = 'Привычка добавлена';
            }
        } catch (InvalidArgumentException $e) {
            $this->addError('title', $e->getMessage());

            return;
        }

        $this->closeForm();
        unset($this->habits);
        $this->dispatch('habits-changed');
        $this->dispatch('notify', message: $message);
    }

    public function archive(int $habitId, HabitService $service): void
    {
        $service->archive(auth()->user(), $habitId);

        if ($this->statsHabitId === $habitId) {
            $this->statsHabitId = null;
        }

        unset($this->habits, $this->archived, $this->stats);
        $this->dispatch('habits-changed');
        $this->dispatch('notify', message: 'Привычка в архиве. История сохранена.');
    }

    public function restore(int $habitId, HabitService $service): void
    {
        try {
            $service->restore(auth()->user(), $habitId);
        } catch (\Throwable) {
            return;
        }

        unset($this->habits, $this->archived);
        $this->dispatch('habits-changed');
        $this->dispatch('notify', message: 'Привычка восстановлена');
    }

    public function showStats(int $habitId): void
    {
        $this->statsHabitId = $this->statsHabitId === $habitId ? null : $habitId;
        unset($this->stats);
    }

    public function toggleArchive(): void
    {
        $this->showArchive = ! $this->showArchive;
    }

    public function render(UserClock $clock): View
    {
        $day = $this->day();
        $done = $this->habits->where('is_done', true)->count();
        $total = $this->habits->count();

        return view('livewire.habits-tile', [
            'dayLabel' => $day->isSameDay($clock->today()) ? 'сегодня' : RuDate::dayMonth($day),
            'done' => $done,
            'total' => $total,
            'percent' => $total > 0 ? (int) round($done / $total * 100) : 0,
            'colors' => self::COLORS,
            'emojis' => self::EMOJIS,
        ]);
    }
}
