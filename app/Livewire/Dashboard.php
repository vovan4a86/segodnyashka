<?php

namespace App\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Каркас кабинета. На этапах 1–2 здесь только плитка профиля;
 * остальные плитки (календарь, привычки, новости, развлечения)
 * подключаются на следующих этапах в зарезервированные ячейки сетки.
 */
#[Layout('layouts.cabinet')]
#[Title('Мой день — Сегодняшка')]
class Dashboard extends Component
{
    public function render(): View
    {
        return view('livewire.dashboard');
    }
}
