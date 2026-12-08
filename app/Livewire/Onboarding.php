<?php

namespace App\Livewire;

use App\Livewire\Concerns\ManagesProfileForm;
use App\Models\Interest;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Мастер первого входа: 1) дата рождения  2) интересы  3) первая привычка.
 */
#[Layout('layouts.cabinet')]
#[Title('Знакомство — Сегодняшка')]
class Onboarding extends Component
{
    use ManagesProfileForm;

    public int $step = 1;

    public string $habitTitle = '';

    public function mount(): void
    {
        $profile = auth()->user()->ensureProfile();

        if ($profile->isOnboarded()) {
            $this->redirectRoute('dashboard', navigate: true);

            return;
        }

        $this->loadProfileForm();
    }

    public function nextFromStep1(): void
    {
        $this->validate(
            [
                'birthDate' => $this->profileRules()['birthDate'],
                'timezone' => $this->profileRules()['timezone'],
            ],
            $this->profileMessages(),
        );

        $this->step = 2;
    }

    public function nextFromStep2(): void
    {
        $rules = $this->profileRules();

        $this->validate(
            [
                'selectedInterests' => $rules['selectedInterests'],
                'selectedInterests.*' => $rules['selectedInterests.*'],
            ],
            $this->profileMessages(),
        );

        $this->step = 3;
    }

    public function back(): void
    {
        $this->step = max(1, $this->step - 1);
    }

    public function finish(bool $withHabit = true): void
    {
        $this->validate($this->profileRules(), $this->profileMessages());

        if ($withHabit) {
            $this->validate(
                ['habitTitle' => ['nullable', 'string', 'max:120']],
                ['habitTitle.max' => 'Название привычки — не длиннее 120 символов.'],
            );
        }

        $user = auth()->user();
        $this->persistProfile();

        $profile = $user->ensureProfile();
        $profile->update(['onboarded_at' => now()]);

        $title = trim($this->habitTitle);

        if ($withHabit && $title !== '') {
            $user->habits()->create([
                'title' => $title,
                'emoji' => '✅',
                'color' => 'emerald',
                'starts_on' => now($profile->timezone)->toDateString(),
            ]);
        }

        $this->redirectRoute('dashboard', navigate: true);
    }

    public function skipHabit(): void
    {
        $this->finish(false);
    }

    public function render(): View
    {
        return view('livewire.onboarding', [
            'interests' => Interest::orderBy('sort')->get(),
            'maxInterests' => config('segodnyashka.max_interests'),
            'timezones' => config('segodnyashka.timezones'),
        ]);
    }
}
