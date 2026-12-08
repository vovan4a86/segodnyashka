<div class="mx-auto max-w-2xl py-4 sm:py-10">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-white sm:text-3xl">Давайте знакомиться 👋</h1>
        <p class="mt-1 text-slate-400">Три коротких шага — и кабинет будет настроен под вас.</p>
    </div>

    {{-- Прогресс --}}
    <ol class="mb-6 flex items-center gap-2" aria-label="Шаги">
        @foreach ([1 => 'Дата рождения', 2 => 'Интересы', 3 => 'Привычка'] as $n => $label)
            <li class="flex flex-1 items-center gap-2">
                <span @class([
                    'grid size-7 shrink-0 place-items-center rounded-full text-xs font-bold transition',
                    'bg-violet-500 text-white' => $step >= $n,
                    'bg-white/10 text-slate-400' => $step < $n,
                ])>{{ $step > $n ? '✓' : $n }}</span>
                <span @class(['hidden text-sm sm:inline', 'text-white' => $step === $n, 'text-slate-500' => $step !== $n])>{{ $label }}</span>
                @if ($n < 3)
                    <span class="h-px flex-1 bg-white/10"></span>
                @endif
            </li>
        @endforeach
    </ol>

    <div class="tile tile-violet" wire:key="step-{{ $step }}">

        {{-- ШАГ 1 --}}
        @if ($step === 1)
            <form wire:submit="nextFromStep1" class="space-y-5" novalidate>
                <div>
                    <label for="birthDate" class="field-label">Дата рождения</label>
                    <input id="birthDate" type="date" wire:model="birthDate"
                           max="{{ now()->toDateString() }}" min="{{ now()->subYears(120)->toDateString() }}"
                           class="field-input" required>
                    @error('birthDate') <p class="field-error">{{ $message }}</p> @enderror
                    <p class="field-hint">По ней рассчитываются возраст и знак зодиака. Сервис — для пользователей от 18 лет.</p>
                </div>

                <div>
                    <label for="timezone" class="field-label">Часовой пояс</label>
                    <select id="timezone" wire:model="timezone" class="field-input">
                        @foreach ($timezones as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('timezone') <p class="field-error">{{ $message }}</p> @enderror
                    <p class="field-hint">От него зависит, какой день считается «сегодняшним».</p>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="btn-primary" wire:loading.attr="disabled">
                        Далее <span wire:loading wire:target="nextFromStep1" class="animate-pulse">…</span>
                    </button>
                </div>
            </form>
        @endif

        {{-- ШАГ 2 --}}
        @if ($step === 2)
            <form wire:submit="nextFromStep2" class="space-y-5" novalidate>
                <div>
                    <div class="flex items-baseline justify-between">
                        <h2 class="text-lg font-semibold text-white">Что вам интересно?</h2>
                        <span class="text-sm text-slate-400">{{ count($selectedInterests) }} / {{ $maxInterests }}</span>
                    </div>
                    <p class="mt-1 text-sm text-slate-400">По этим темам мы будем подбирать новости. Изменить выбор можно в любой момент.</p>
                </div>

                <div class="flex flex-wrap gap-2" role="group" aria-label="Интересы">
                    @foreach ($interests as $interest)
                        @php $active = in_array($interest->id, $selectedInterests, true); @endphp
                        <button type="button" wire:click="toggleInterest({{ $interest->id }})" wire:key="int-{{ $interest->id }}"
                                aria-pressed="{{ $active ? 'true' : 'false' }}"
                                @class(['chip', 'chip-active' => $active])>
                            <span>{{ $interest->emoji }}</span>{{ $interest->title }}
                        </button>
                    @endforeach
                </div>
                @error('selectedInterests') <p class="field-error">{{ $message }}</p> @enderror

                <div class="flex justify-between">
                    <button type="button" wire:click="back" class="btn-ghost">Назад</button>
                    <button type="submit" class="btn-primary">Далее</button>
                </div>
            </form>
        @endif

        {{-- ШАГ 3 --}}
        @if ($step === 3)
            <form wire:submit="finish" class="space-y-5" novalidate>
                <div>
                    <h2 class="text-lg font-semibold text-white">Первая привычка</h2>
                    <p class="mt-1 text-sm text-slate-400">Например: «Выпить воду», «Прогулка 20 минут», «Чтение». Можно пропустить и добавить позже.</p>
                </div>

                <div>
                    <label for="habitTitle" class="field-label">Название</label>
                    <input id="habitTitle" type="text" wire:model="habitTitle" maxlength="120"
                           placeholder="Что хотите делать регулярно?" class="field-input">
                    @error('habitTitle') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="flex flex-wrap justify-between gap-2">
                    <button type="button" wire:click="back" class="btn-ghost">Назад</button>
                    <div class="flex gap-2">
                        <button type="button" wire:click="skipHabit" class="btn-ghost" wire:loading.attr="disabled">Пропустить</button>
                        <button type="submit" class="btn-primary" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="finish">Открыть кабинет</span>
                            <span wire:loading wire:target="finish">Сохраняем…</span>
                        </button>
                    </div>
                </div>
            </form>
        @endif
    </div>
</div>
