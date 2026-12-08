<div class="tile tile-amber" wire:key="profile-tile">
    <div class="flex items-center justify-between">
        <h2 class="tile-title">👤 Профиль</h2>
        @unless ($editing)
            <button type="button" wire:click="edit" class="btn-ghost !px-2.5 !py-1.5 text-xs">Изменить</button>
        @endunless
    </div>

    @if ($editing)
        {{-- РЕДАКТИРОВАНИЕ --}}
        <form wire:submit="save" class="mt-4 space-y-5" novalidate>
            <div>
                <label for="pt-birth" class="field-label">Дата рождения</label>
                <input id="pt-birth" type="date" wire:model="birthDate"
                       max="{{ now()->toDateString() }}" min="{{ now()->subYears(120)->toDateString() }}"
                       class="field-input" required>
                @error('birthDate') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="pt-tz" class="field-label">Часовой пояс</label>
                <select id="pt-tz" wire:model="timezone" class="field-input">
                    @foreach ($timezones as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error('timezone') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <div class="mb-2 flex items-baseline justify-between">
                    <span class="field-label !mb-0">Интересы</span>
                    <span class="text-xs text-slate-400">{{ count($selectedInterests) }} / {{ $maxInterests }}</span>
                </div>
                <div class="flex flex-wrap gap-2" role="group" aria-label="Интересы">
                    @foreach ($allInterests as $interest)
                        @php $active = in_array($interest->id, $selectedInterests, true); @endphp
                        <button type="button" wire:click="toggleInterest({{ $interest->id }})" wire:key="pt-int-{{ $interest->id }}"
                                aria-pressed="{{ $active ? 'true' : 'false' }}"
                                @class(['chip', 'chip-active' => $active])>
                            <span>{{ $interest->emoji }}</span>{{ $interest->title }}
                        </button>
                    @endforeach
                </div>
                @error('selectedInterests') <p class="field-error">{{ $message }}</p> @enderror
                <p class="field-hint">После сохранения подборка новостей пересчитается.</p>
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" wire:click="cancel" class="btn-ghost">Отмена</button>
                <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">Сохранить</span>
                    <span wire:loading wire:target="save">Сохраняем…</span>
                </button>
            </div>
        </form>
    @else
        {{-- ПРОСМОТР --}}
        @if ($sign)
            <div class="mt-4 flex items-center gap-4">
                <div class="grid size-16 shrink-0 place-items-center rounded-2xl border border-white/10 bg-gradient-to-br from-violet-500/20 to-amber-400/10 text-4xl" aria-hidden="true">
                    {{ $sign->symbol() }}
                </div>
                <div class="min-w-0">
                    <p class="text-2xl font-bold text-white">{{ $ageLabel }}</p>
                    <p class="text-sm text-slate-300">{{ $sign->title() }} · {{ $sign->element() }}</p>
                    <p class="text-xs text-slate-500">{{ $sign->period() }}</p>
                </div>
            </div>

            <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                <div class="rounded-xl bg-white/5 p-3">
                    <dt class="text-xs text-slate-500">Дата рождения</dt>
                    <dd class="mt-0.5 font-medium text-white">{{ $profile->birth_date->translatedFormat('j F Y') }}</dd>
                </div>
                <div class="rounded-xl bg-white/5 p-3">
                    <dt class="text-xs text-slate-500">До дня рождения</dt>
                    <dd class="mt-0.5 font-medium text-white">
                        @if ($daysToBirthday === 0)
                            🎉 сегодня!
                        @else
                            {{ $daysLabel }}
                        @endif
                    </dd>
                </div>
            </dl>
        @endif

        <div class="mt-5">
            <h3 class="mb-2 text-xs font-medium uppercase tracking-wide text-slate-500">Интересы</h3>
            @if ($profile->interests->isEmpty())
                <div class="rounded-xl border border-dashed border-white/10 p-4 text-center text-sm text-slate-400">
                    Интересы не выбраны — новости будут общими.
                    <button type="button" wire:click="edit" class="mt-2 block w-full text-violet-300 hover:underline">Выбрать интересы</button>
                </div>
            @else
                <ul class="flex flex-wrap gap-2">
                    @foreach ($profile->interests as $interest)
                        <li class="chip cursor-default hover:bg-white/5" wire:key="v-int-{{ $interest->id }}">
                            <span>{{ $interest->emoji }}</span>{{ $interest->title }}
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Баннер изменения интересов --}}
        @if ($lastChange)
            <div class="mt-4 animate-pop rounded-xl border border-emerald-400/30 bg-emerald-500/10 p-3 text-sm text-emerald-100" role="status">
                <div class="flex items-start justify-between gap-2">
                    <p class="font-medium">Интересы обновлены — подборка новостей будет пересчитана.</p>
                    <button type="button" wire:click="dismissChange" class="text-emerald-300 hover:text-white" aria-label="Закрыть">✕</button>
                </div>
                @if ($lastChange['added'])
                    <p class="mt-1 text-emerald-200/90">Добавлено: {{ implode(', ', $lastChange['added']) }}</p>
                @endif
                @if ($lastChange['removed'])
                    <p class="mt-0.5 text-emerald-200/90">Убрано: {{ implode(', ', $lastChange['removed']) }}</p>
                @endif
            </div>
        @endif
    @endif
</div>
