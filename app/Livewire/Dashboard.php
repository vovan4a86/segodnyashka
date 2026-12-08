<?php

namespace App\Livewire;

use App\Services\UserClock;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Каркас кабинета и владелец «выбранного дня».
 *
 * Дата хранится в URL (?date=ГГГГ-ММ-ДД): сохраняется при перезагрузке,
 * работает кнопка «Назад». Дочерние плитки получают её параметром
 * и перерисовываются при смене дня (ключ wire:key включает дату).
 */
#[Layout('layouts.cabinet')]
#[Title('Мой день — Сегодняшка')]
class Dashboard extends Component
{
    #[Url(as: 'date', history: true, keep: false)]
    public string $date = '';

    public function mount(UserClock $clock): void
    {
        $this->date = $clock->parse($this->date)->toDateString();
    }

    /** Календарь сообщает о выборе дня. */
    #[On('date-selected')]
    public function selectDate(string $date, UserClock $clock): void
    {
        $this->date = $clock->parse($date)->toDateString();
    }

    public function render(UserClock $clock): View
    {
        // Страховка: параметр в URL могли подменить вручную.
        $this->date = $clock->parse($this->date)->toDateString();

        return view('livewire.dashboard', [
            'selected' => $clock->parse($this->date),
            'today' => $clock->today(),
        ]);
    }
}
