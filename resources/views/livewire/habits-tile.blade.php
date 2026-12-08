<div class="tile tile-emerald">
    {{-- Заголовок + прогресс --}}
    <div class="flex items-center justify-between gap-2">
        <h2 class="tile-title">✅ Привычки <span class="font-normal normal-case text-slate-500">· {{ $dayLabel }}</span></h2>
        <button type="button" wire:click="openCreate" class="btn-ghost !px-2.5 !py-1.5 text-xs">+ Добавить</button>
    </div>

    @if ($total > 0)
        <div class="mt-4">
            <div class="mb-1.5 flex items-baseline justify-between text-sm">
                <span class="text-slate-300">Выполнено <b class="text-white">{{ $done }}</b> из {{ $total }}</span>
                <span class="text-slate-400">{{ $percent }}%</span>
            </div>
            <div class="h-2 overflow-hidden rounded-full bg-white/10" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                <div class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-teal-300 transition-all duration-500" style="width: {{ $percent }}%"></div>
            </div>
        </div>
    @endif

    @if ($this->isFuture)
        <p class="mt-3 rounded-lg border border-sky-400/20 bg-sky-500/10 p-2.5 text-xs text-sky-200">
            Этот день ещё не наступил — отметки за будущее недоступны.
        </p>
    @endif

    @error('toggle')
        <p class="mt-3 rounded-lg border border-rose-400/30 bg-rose-500/10 p-2.5 text-sm text-rose-200" role="alert">{{ $message }}</p>
    @enderror

    {{-- ФОРМА --}}
    @if ($formOpen)
        <form wire:submit="save" class="mt-4 animate-pop space-y-4 rounded-xl border border-white/10 bg-night-900/60 p-4" novalidate>
            <p class="text-sm font-semibold text-white">{{ $editingId ? 'Изменить привычку' : 'Новая привычка' }}</p>

            <div>
                <label for="h-title" class="field-label">Название</label>
                <input id="h-title" type="text" wire:model="title" maxlength="120" class="field-input" placeholder="Например: Выпить 2 литра воды" autofocus>
                @error('title') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <span class="field-label">Значок</span>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($emojis as $e)
                        <button type="button" wire:click="pickEmoji('{{ $e }}')" wire:key="emo-{{ $loop->index }}"
                                aria-pressed="{{ $emoji === $e ? 'true' : 'false' }}"
                                @class(['grid size-9 place-items-center rounded-lg border text-lg transition', 'border-emerald-400 bg-emerald-500/20' => $emoji === $e, 'border-white/10 bg-white/5 hover:bg-white/10' => $emoji !== $e])>{{ $e }}</button>
                    @endforeach
                </div>
            </div>

            <div>
                <span class="field-label">Цвет</span>
                <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Цвет">
                    @foreach ($colors as $key => $label)
                        <label wire:key="col-{{ $key }}" title="{{ $label }}" class="cursor-pointer">
                            <input type="radio" wire:model="color" value="{{ $key }}" class="peer sr-only">
                            <span class="block size-7 rounded-full ring-2 ring-transparent ring-offset-2 ring-offset-night-900 transition peer-checked:ring-white peer-focus-visible:ring-violet-300 {{ \App\Support\HabitColor::bg($key) }}"></span>
                        </label>
                    @endforeach
                </div>
                @error('color') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            @unless ($editingId)
                <p class="field-hint">Привычка начнётся с {{ $this->isFuture ? 'сегодняшнего дня' : 'выбранного дня' }} и будет ежедневной.</p>
            @endunless

            <div class="flex justify-end gap-2">
                <button type="button" wire:click="closeForm" class="btn-ghost">Отмена</button>
                <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">Сохранить</span>
                    <span wire:loading wire:target="save">Сохраняем…</span>
                </button>
            </div>
        </form>
    @endif

    {{-- СПИСОК --}}
    <div class="mt-4 space-y-2">
        {{-- Скелетон при смене дня --}}
        <div wire:loading.block wire:target="date" class="hidden space-y-2">
            @for ($i = 0; $i < 3; $i++) <div class="skeleton h-12"></div> @endfor
        </div>

        @forelse ($this->habits as $habit)
            <div wire:key="habit-{{ $habit->id }}-{{ $date }}" class="animate-fade-up rounded-xl border border-white/10 bg-white/[0.03]">
                <div class="flex items-center gap-3 p-2.5">
                    <button type="button" wire:click="toggle({{ $habit->id }})"
                            @disabled($this->isFuture)
                            role="checkbox" aria-checked="{{ $habit->is_done ? 'true' : 'false' }}"
                            aria-label="{{ $habit->title }}: {{ $habit->is_done ? 'выполнено, нажмите чтобы снять' : 'отметить выполненной' }}"
                            @class([
                                'grid size-9 shrink-0 place-items-center rounded-xl border-2 text-lg transition focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300 disabled:cursor-not-allowed disabled:opacity-40',
                                \App\Support\HabitColor::bg($habit->color).' border-transparent text-white scale-100' => $habit->is_done,
                                'border-white/20 text-transparent hover:border-white/40' => ! $habit->is_done,
                            ])>
                        <span wire:loading.remove wire:target="toggle({{ $habit->id }})">✓</span>
                        <span wire:loading wire:target="toggle({{ $habit->id }})" class="size-4 animate-spin rounded-full border-2 border-white/60 border-t-transparent"></span>
                    </button>

                    <div class="min-w-0 flex-1">
                        <p @class(['truncate text-sm font-medium', 'text-slate-500 line-through' => $habit->is_done, 'text-white' => ! $habit->is_done])>
                            <span aria-hidden="true">{{ $habit->emoji }}</span> {{ $habit->title }}
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-0.5">
                        <button type="button" wire:click="showStats({{ $habit->id }})" class="rounded-lg p-1.5 text-slate-400 hover:bg-white/10 hover:text-white" title="История" aria-label="История: {{ $habit->title }}" aria-expanded="{{ $statsHabitId === $habit->id ? 'true' : 'false' }}">📊</button>
                        <button type="button" wire:click="openEdit({{ $habit->id }})" class="rounded-lg p-1.5 text-slate-400 hover:bg-white/10 hover:text-white" title="Изменить" aria-label="Изменить: {{ $habit->title }}">✏️</button>
                        <button type="button" wire:click="archive({{ $habit->id }})"
                                wire:confirm="Отправить «{{ $habit->title }}» в архив? История выполнения сохранится."
                                class="rounded-lg p-1.5 text-slate-400 hover:bg-white/10 hover:text-white" title="В архив" aria-label="В архив: {{ $habit->title }}">🗄️</button>
                    </div>
                </div>

                {{-- ИСТОРИЯ --}}
                @if ($statsHabitId === $habit->id && $this->stats)
                    @php $s = $this->stats; @endphp
                    <div class="animate-pop border-t border-white/10 p-3">
                        <dl class="grid grid-cols-2 gap-2 text-center sm:grid-cols-4">
                            <div class="rounded-lg bg-white/5 p-2">
                                <dt class="text-[11px] text-slate-500">Серия</dt>
                                <dd class="text-lg font-bold text-white">🔥 {{ $s['current_streak'] }}</dd>
                            </div>
                            <div class="rounded-lg bg-white/5 p-2">
                                <dt class="text-[11px] text-slate-500">Лучшая</dt>
                                <dd class="text-lg font-bold text-white">{{ $s['best_streak'] }}</dd>
                            </div>
                            <div class="rounded-lg bg-white/5 p-2">
                                <dt class="text-[11px] text-slate-500">7 дней</dt>
                                <dd class="text-lg font-bold text-white">{{ $s['done_7'] }}/{{ $s['days_7'] }}</dd>
                            </div>
                            <div class="rounded-lg bg-white/5 p-2">
                                <dt class="text-[11px] text-slate-500">30 дней</dt>
                                <dd class="text-lg font-bold text-white">{{ $s['percent_30'] }}%</dd>
                            </div>
                        </dl>

                        <p class="mb-1.5 mt-3 text-[11px] text-slate-500">Последние 12 недель · всего выполнено: {{ $s['total_done'] }}</p>
                        <div class="grid grid-flow-col grid-rows-7 gap-[3px] overflow-x-auto pb-1" role="img" aria-label="Тепловая карта выполнения за 12 недель">
                            @php
                                // Выравниваем начало сетки по понедельнику
                                $firstDow = \Carbon\CarbonImmutable::parse($s['grid'][0]['date'])->dayOfWeekIso - 1;
                            @endphp
                            @for ($i = 0; $i < $firstDow; $i++) <span class="size-3"></span> @endfor
                            @foreach ($s['grid'] as $cell)
                                <span title="{{ \Carbon\CarbonImmutable::parse($cell['date'])->translatedFormat('j F') }}: {{ $cell['done'] ? 'сделано' : ($cell['active'] ? 'не сделано' : 'привычки ещё не было') }}"
                                      @class([
                                          'size-3 rounded-[3px]',
                                          \App\Support\HabitColor::bg($habit->color) => $cell['done'],
                                          'bg-white/10' => ! $cell['done'] && $cell['active'],
                                          'bg-white/[0.03]' => ! $cell['active'],
                                          'outline outline-1 outline-white' => $cell['date'] === $date,
                                      ])></span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @empty
            @unless ($formOpen)
                <div class="rounded-xl border border-dashed border-white/10 p-6 text-center">
                    <p class="text-3xl">🌱</p>
                    @if ($this->isFuture)
                        <p class="mt-2 text-sm text-slate-400">На этот день пока ничего нет.</p>
                    @else
                        <p class="mt-2 text-sm text-slate-300">На {{ $dayLabel === 'сегодня' ? 'сегодня' : $dayLabel }} привычек нет.</p>
                        <p class="mt-1 text-xs text-slate-500">Привычка показывается начиная с даты, с которой её создали.</p>
                        <button type="button" wire:click="openCreate" class="btn-primary mt-4">Добавить привычку</button>
                    @endif
                </div>
            @endunless
        @endforelse
    </div>

    {{-- АРХИВ --}}
    @if ($this->archived->isNotEmpty())
        <div class="mt-4 border-t border-white/10 pt-3">
            <button type="button" wire:click="toggleArchive" class="flex w-full items-center justify-between text-xs text-slate-400 hover:text-white" aria-expanded="{{ $showArchive ? 'true' : 'false' }}">
                <span>🗄️ Архив ({{ $this->archived->count() }})</span>
                <span>{{ $showArchive ? '▲' : '▼' }}</span>
            </button>
            @if ($showArchive)
                <ul class="mt-2 space-y-1.5">
                    @foreach ($this->archived as $a)
                        <li class="flex items-center justify-between gap-2 rounded-lg bg-white/[0.03] px-3 py-2 text-sm" wire:key="arch-{{ $a->id }}">
                            <span class="truncate text-slate-400">{{ $a->emoji }} {{ $a->title }}</span>
                            <button type="button" wire:click="restore({{ $a->id }})" class="shrink-0 text-xs text-emerald-300 hover:underline">Вернуть</button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif
</div>
