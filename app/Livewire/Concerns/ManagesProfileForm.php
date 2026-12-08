<?php

namespace App\Livewire\Concerns;

use App\Models\Interest;
use App\Rules\BirthDate;
use Illuminate\Validation\Rule;

/**
 * Общая логика формы профиля (дата рождения, часовой пояс, интересы)
 * для онбординга и для редактирования в кабинете.
 */
trait ManagesProfileForm
{
    public string $birthDate = '';

    public string $timezone = '';

    /** @var array<int, int> */
    public array $selectedInterests = [];

    protected function loadProfileForm(): void
    {
        $profile = auth()->user()->ensureProfile();

        $this->birthDate = $profile->birth_date?->format('Y-m-d') ?? '';
        $this->timezone = $profile->timezone ?: config('segodnyashka.default_timezone');
        $this->selectedInterests = $profile->interests()->pluck('interests.id')->map(fn ($id) => (int) $id)->all();
    }

    protected function profileRules(): array
    {
        $tz = array_key_exists($this->timezone, config('segodnyashka.timezones'))
            ? $this->timezone
            : config('segodnyashka.default_timezone');

        return [
            'birthDate' => ['required', new BirthDate($tz)],
            'timezone' => ['required', Rule::in(array_keys(config('segodnyashka.timezones')))],
            'selectedInterests' => [
                'array',
                'min:'.config('segodnyashka.min_interests'),
                'max:'.config('segodnyashka.max_interests'),
            ],
            'selectedInterests.*' => ['integer', 'exists:interests,id'],
        ];
    }

    protected function profileMessages(): array
    {
        return [
            'birthDate.required' => 'Укажите дату рождения.',
            'timezone.in' => 'Выберите часовой пояс из списка.',
            'selectedInterests.min' => 'Выберите хотя бы :min интерес — по ним подбираются новости.',
            'selectedInterests.max' => 'Можно выбрать не больше :max интересов.',
            'selectedInterests.*.exists' => 'Один из выбранных интересов не найден.',
        ];
    }

    public function toggleInterest(int $id): void
    {
        if (in_array($id, $this->selectedInterests, true)) {
            $this->selectedInterests = array_values(array_diff($this->selectedInterests, [$id]));
        } else {
            $this->selectedInterests[] = $id;
        }

        $this->resetErrorBag('selectedInterests');
    }

    /**
     * Сохраняет профиль и возвращает сводку изменения интересов
     * (нужна дальше для пересчёта подборки новостей).
     *
     * @return array{added: array<int,string>, removed: array<int,string>}
     */
    protected function persistProfile(): array
    {
        $profile = auth()->user()->ensureProfile();

        $before = $profile->interests()->pluck('interests.id')->all();

        $profile->update([
            'birth_date' => $this->birthDate,
            'timezone' => $this->timezone,
        ]);

        $ids = array_values(array_unique(array_map('intval', $this->selectedInterests)));
        $profile->interests()->sync($ids);

        $added = Interest::whereIn('id', array_diff($ids, $before))->pluck('title')->all();
        $removed = Interest::whereIn('id', array_diff($before, $ids))->pluck('title')->all();

        return ['added' => $added, 'removed' => $removed];
    }
}
