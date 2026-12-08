<?php

namespace App\Livewire\Profile;

use App\Livewire\Concerns\ManagesProfileForm;
use App\Models\Interest;
use App\Services\ProfileInsights;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Плитка профиля: возраст, знак зодиака, интересы + редактирование.
 */
class ProfileTile extends Component
{
    use ManagesProfileForm;

    public bool $editing = false;

    /** Сводка последнего изменения интересов — показываем баннером. */
    public ?array $lastChange = null;

    public function mount(): void
    {
        $this->loadProfileForm();
    }

    public function edit(): void
    {
        $this->loadProfileForm();
        $this->resetValidation();
        $this->lastChange = null;
        $this->editing = true;
    }

    public function cancel(): void
    {
        $this->loadProfileForm();
        $this->resetValidation();
        $this->editing = false;
    }

    public function save(): void
    {
        $this->validate($this->profileRules(), $this->profileMessages());

        $change = $this->persistProfile();

        $this->editing = false;
        $this->lastChange = ($change['added'] || $change['removed']) ? $change : null;

        // Плитка новостей подписана на это событие и пересчитает подборку.
        // Отправляем только если интересы реально изменились — иначе баннер «подборка
        // пересчитана» появлялся бы и при смене одного лишь часового пояса.
        if ($change['added'] || $change['removed']) {
            $this->dispatch('interests-updated', added: $change['added'], removed: $change['removed']);
        }

        $this->dispatch('profile-updated');
        $this->dispatch('notify', message: 'Профиль сохранён');
    }

    public function dismissChange(): void
    {
        $this->lastChange = null;
    }

    #[On('profile-updated')]
    public function refreshAfterUpdate(): void
    {
        // Перерисовка плитки — данные берутся из БД в render().
    }

    public function render(ProfileInsights $insights): View
    {
        $profile = auth()->user()->ensureProfile()->load('interests');
        $birth = $profile->birth_date;

        return view('livewire.profile.profile-tile', [
            'profile' => $profile,
            'age' => $birth ? $insights->age($birth, $profile->timezone) : null,
            'ageLabel' => $birth ? $insights->ageLabel($insights->age($birth, $profile->timezone)) : null,
            'sign' => $birth ? $insights->sign($birth) : null,
            'daysToBirthday' => $birth ? $insights->daysToBirthday($birth, $profile->timezone) : null,
            'daysLabel' => $birth ? $insights->daysLabel($insights->daysToBirthday($birth, $profile->timezone)) : null,
            'allInterests' => Interest::orderBy('sort')->get(),
            'maxInterests' => config('segodnyashka.max_interests'),
            'timezones' => config('segodnyashka.timezones'),
        ]);
    }
}
