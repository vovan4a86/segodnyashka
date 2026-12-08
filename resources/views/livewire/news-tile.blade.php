<div class="tile tile-slate" @if ($refreshing) wire:poll.4s="poll" @endif>

    {{-- ===== Заголовок ===== --}}
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="tile-title">📰 Новости для вас</h2>
        <div class="flex items-center gap-2">
            <button type="button" wire:click="toggleAdaptPanel" class="btn-ghost !px-2.5 !py-1.5 text-xs" aria-expanded="{{ $showAdaptPanel ? 'true' : 'false' }}">
                🎯 Моя адаптация
            </button>
            <button type="button" wire:click="refresh" wire:loading.attr="disabled" wire:target="refresh" class="btn-ghost !px-2.5 !py-1.5 text-xs" title="Загрузить свежие новости">
                <span @class(['inline-block', 'animate-spin' => $refreshing])>↻</span> Обновить
            </button>
        </div>
    </div>

    <p class="mt-1 text-xs text-slate-500">
        Реальные публикации российских СМИ. Названия и ссылки — из источников, мы ничего не пишем за них. Порядок рассчитан по вашим интересам.
    </p>

    {{-- ===== Состояние источников ===== --}}
    @if ($state === 'failed')
        <div class="mt-4 rounded-xl border border-rose-400/30 bg-rose-500/10 p-3 text-sm text-rose-100" role="alert">
            <p class="font-medium">⚠️ Источники новостей сейчас недоступны</p>
            <p class="mt-1 text-rose-200/80">
                Ни один из источников не ответил.
                @if ($lastOkAt)
                    Ниже — сохранённые новости, последний раз обновлялись {{ $lastOkAt->format('d.m в H:i') }}.
                @else
                    Сохранённых новостей пока нет.
                @endif
            </p>
            @if ($failures)
                <ul class="mt-2 space-y-0.5 text-xs text-rose-200/70">
                    @foreach ($failures as $name => $reason)
                        <li>• {{ $name }} — {{ $reason }}</li>
                    @endforeach
                </ul>
            @endif
            <button type="button" wire:click="refresh" class="btn-ghost mt-3 text-xs">Повторить попытку</button>
        </div>
    @elseif ($state === 'partial')
        <div class="mt-4 rounded-xl border border-amber-400/30 bg-amber-500/10 p-3 text-xs text-amber-100" role="status">
            Часть источников не ответила: {{ implode(', ', array_keys($failures)) }}. Подборка составлена из остальных.
            @if ($lastOkAt) <span class="text-amber-200/70">Обновлено {{ $lastOkAt->format('d.m в H:i') }}.</span> @endif
        </div>
    @endif

    {{-- ===== Отмена скрытия ===== --}}
    @if ($lastHidden)
        <div class="mt-4 flex animate-pop flex-wrap items-center justify-between gap-2 rounded-xl border border-white/10 bg-night-900/70 p-3 text-xs text-slate-300" role="status">
            <span class="min-w-0">Скрыто: «{{ $lastHidden['title'] }}». Похожее будет попадаться реже.</span>
            <span class="flex shrink-0 gap-2">
                <button type="button" wire:click="undoHide" class="btn-ghost !px-2.5 !py-1 text-xs">↩ Вернуть</button>
                <button type="button" wire:click="dismissHidden" class="text-slate-500 hover:text-white" aria-label="Закрыть">✕</button>
            </span>
        </div>
    @endif

    {{-- ===== Баннер: изменение интересов ===== --}}
    @if ($interestsChange)
        <div class="mt-4 animate-pop rounded-xl border border-emerald-400/30 bg-emerald-500/10 p-3 text-sm text-emerald-100" role="status">
            <div class="flex items-start justify-between gap-2">
                <p class="font-medium">Подборка пересчитана по новым интересам</p>
                <button type="button" wire:click="dismissChange" class="text-emerald-300 hover:text-white" aria-label="Закрыть">✕</button>
            </div>
            @if ($interestsChange['added'])
                <p class="mt-1 text-emerald-200/90">➕ Добавлено: {{ implode(', ', $interestsChange['added']) }}</p>
            @endif
            @if ($interestsChange['removed'])
                <p class="mt-0.5 text-emerald-200/90">➖ Убрано: {{ implode(', ', $interestsChange['removed']) }}</p>
            @endif
            @if ($interestsChange['up'])
                <p class="mt-2 text-xs font-medium text-emerald-200">Поднялись выше:</p>
                <ul class="mt-0.5 space-y-0.5 text-xs text-emerald-100/90">
                    @foreach ($interestsChange['up'] as $u)
                        <li class="truncate">↑ {{ $u['delta'] }} · {{ $u['title'] }}</li>
                    @endforeach
                </ul>
            @endif
            @if ($interestsChange['down'])
                <p class="mt-2 text-xs font-medium text-emerald-200">Опустились ниже:</p>
                <ul class="mt-0.5 space-y-0.5 text-xs text-emerald-100/90">
                    @foreach ($interestsChange['down'] as $d)
                        <li class="truncate">↓ {{ $d['delta'] }} · {{ $d['title'] }}</li>
                    @endforeach
                </ul>
            @endif
            @if ($interestsChange['new'])
                <p class="mt-2 text-xs text-emerald-200/80">Появилось новых в топе-30: {{ $interestsChange['new'] }}</p>
            @endif
            <p class="mt-2 text-[11px] text-emerald-200/60">Причина каждой новости — под кнопкой «Почему здесь?».</p>
        </div>
    @endif

    {{-- ===== Панель адаптации ===== --}}
    @if ($showAdaptPanel)
        @php $a = $this->adaptSummary; @endphp
        <div class="mt-4 animate-pop rounded-xl border border-white/10 bg-night-900/60 p-4 text-sm">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="font-semibold text-white">🎯 Как подборка подстраивается под вас</p>
                    <p class="mt-1 text-xs text-slate-400">
                        Кнопки 👍 «Интересно» и 👎 «Не интересно» меняют порядок: мы запоминаем темы, источники и слова из ваших реакций.
                        «Не интересно» ещё и скрывает новость. Всё это можно сбросить.
                    </p>
                </div>
                <button type="button" wire:click="toggleAdaptPanel" class="text-slate-400 hover:text-white" aria-label="Закрыть">✕</button>
            </div>

            {{-- Переключатель --}}
            <label class="mt-3 flex cursor-pointer items-center justify-between gap-3 rounded-lg bg-white/5 px-3 py-2">
                <span>
                    <span class="block text-white">Учитывать мои реакции</span>
                    <span class="block text-xs text-slate-400">Выключите, чтобы увидеть порядок только по интересам и сравнить.</span>
                </span>
                <button type="button" wire:click="toggleAdaptation" role="switch" aria-checked="{{ $useAdaptation ? 'true' : 'false' }}"
                        @class(['relative h-6 w-11 shrink-0 rounded-full transition', 'bg-violet-500' => $useAdaptation, 'bg-white/20' => ! $useAdaptation])>
                    <span @class(['absolute top-0.5 size-5 rounded-full bg-white transition-all', 'left-[1.375rem]' => $useAdaptation, 'left-0.5' => ! $useAdaptation])></span>
                </button>
            </label>

            @if ($a['has_data'])
                <dl class="mt-3 grid grid-cols-2 gap-2 text-center">
                    <div class="rounded-lg bg-white/5 p-2"><dt class="text-[11px] text-slate-500">👍 Интересно</dt><dd class="text-lg font-bold text-white">{{ $a['likes'] }}</dd></div>
                    <div class="rounded-lg bg-white/5 p-2"><dt class="text-[11px] text-slate-500">👎 Не интересно</dt><dd class="text-lg font-bold text-white">{{ $a['dislikes'] }}</dd></div>
                </dl>

                @foreach ([['topics', 'Темы'], ['sources', 'Источники'], ['keywords', 'Слова']] as [$key, $title])
                    @if ($a[$key])
                        <div class="mt-3">
                            <p class="mb-1 text-xs font-medium uppercase tracking-wide text-slate-500">{{ $title }}</p>
                            <ul class="space-y-1">
                                @foreach ($a[$key] as $row)
                                    <li class="flex items-center gap-2 text-xs" wire:key="aw-{{ $key }}-{{ $loop->index }}">
                                        <span class="w-28 shrink-0 truncate text-slate-300 sm:w-36">{{ $row['key'] }}</span>
                                        <span class="relative h-1.5 flex-1 rounded-full bg-white/10">
                                            <span class="absolute inset-y-0 {{ $row['weight'] >= 0 ? 'left-1/2 bg-emerald-400' : 'right-1/2 bg-rose-400' }} rounded-full"
                                                  style="width: {{ min(50, abs($row['weight']) * 50) }}%"></span>
                                            <span class="absolute inset-y-[-2px] left-1/2 w-px bg-white/30"></span>
                                        </span>
                                        <span class="w-10 shrink-0 text-right tabular-nums {{ $row['weight'] >= 0 ? 'text-emerald-300' : 'text-rose-300' }}">{{ $row['weight'] > 0 ? '+' : '' }}{{ $row['weight'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach

                <div class="mt-4 border-t border-white/10 pt-3">
                    @if ($confirmReset)
                        <div class="rounded-lg border border-rose-400/30 bg-rose-500/10 p-3" role="alertdialog">
                            <p class="text-rose-100">Сбросить всё? Удалятся накопленные веса и все ваши отметки «интересно / не интересно». Скрытые новости вернутся в ленту.</p>
                            <div class="mt-2 flex gap-2">
                                <button type="button" wire:click="resetAdaptation" class="btn-danger text-xs">Да, сбросить</button>
                                <button type="button" wire:click="cancelReset" class="btn-ghost text-xs">Отмена</button>
                            </div>
                        </div>
                    @else
                        <button type="button" wire:click="askReset" class="btn-danger text-xs">Сбросить адаптацию</button>
                    @endif
                </div>
            @else
                <p class="mt-3 rounded-lg border border-dashed border-white/10 p-3 text-center text-xs text-slate-400">
                    Пока ничего не накоплено. Отметьте несколько новостей — и здесь появится, чему мы научились.
                </p>
            @endif
        </div>
    @endif

    {{-- ===== Нет интересов ===== --}}
    @unless ($this->hasInterests)
        <p class="mt-4 rounded-xl border border-sky-400/20 bg-sky-500/10 p-3 text-xs text-sky-100">
            Интересы не выбраны, поэтому показан общий порядок (по свежести). Выберите интересы в плитке «Профиль» — подборка станет личной.
        </p>
    @endunless

    {{-- ===== Состояние загрузки ===== --}}
    @if ($refreshing && $total === 0)
        <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-busy="true" aria-label="Загружаем новости">
            @for ($i = 0; $i < 4; $i++)
                <div class="rounded-xl border border-white/10 p-4">
                    <div class="skeleton h-3 w-1/3"></div>
                    <div class="skeleton mt-3 h-4 w-full"></div>
                    <div class="skeleton mt-2 h-4 w-5/6"></div>
                    <div class="skeleton mt-4 h-3 w-1/2"></div>
                </div>
            @endfor
        </div>
    @elseif ($total === 0)
        {{-- ===== Нет данных ===== --}}
        @if ($state !== 'failed')
            <div class="mt-4 rounded-xl border border-dashed border-white/10 p-8 text-center">
                <p class="text-3xl">📭</p>
                @if ($hidden > 0)
                    <p class="mt-2 text-sm text-slate-300">Вы скрыли все доступные новости.</p>
                    <p class="mt-1 text-xs text-slate-500">Новые появятся после обновления, либо сбросьте адаптацию, чтобы вернуть скрытые.</p>
                @elseif ($state === 'never')
                    <p class="mt-2 text-sm text-slate-300">Новости ещё не загружены.</p>
                    <p class="mt-1 text-xs text-slate-500">Первая загрузка выполняется в фоне. Нажмите «Обновить» или зайдите через минуту.</p>
                @else
                    <p class="mt-2 text-sm text-slate-300">Свежих новостей пока нет.</p>
                    <p class="mt-1 text-xs text-slate-500">Мы показываем только реальные публикации за последние {{ config('news.max_age_days') }} дней и ничего не придумываем.</p>
                @endif
            </div>
        @endif
    @else
        {{-- ===== Список ===== --}}
        <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($items as $s)
                @php
                    $a = $s->article;
                    $fbReaction = $reactions[$a->id] ?? null;
                    $shift = $useAdaptation ? $s->shift() : 0;
                @endphp
                <article wire:key="news-{{ $a->id }}" class="flex animate-fade-up flex-col rounded-xl border border-white/10 bg-white/[0.03] p-4 transition hover:border-white/20">

                    <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500">
                        <span class="truncate font-medium text-slate-300">{{ $a->source }}</span>
                        <span class="shrink-0" title="{{ $a->published_at?->setTimezone($tz)->format('d.m.Y H:i') }}">
                            {{ $a->published_at ? $a->published_at->locale('ru')->diffForHumans(['short' => true, 'parts' => 1]) : '' }}
                        </span>
                    </div>

                    <h3 class="mt-2 text-sm font-semibold leading-snug text-white">
                        <a href="{{ $a->url }}" target="_blank" rel="noopener noreferrer nofollow" class="hover:text-violet-200 hover:underline">{{ $a->title }}</a>
                    </h3>

                    @if ($a->summary)
                        <p class="mt-1.5 line-clamp-3 text-xs text-slate-400">{{ $a->summary }}</p>
                    @endif

                    {{-- Краткие причины (до трёх бейджей) --}}
                    <div class="mt-3 flex flex-wrap gap-1">
                        @php
                            $badges = collect($s->reasons)->filter(fn ($r) => $r['type'] !== 'freshness')->take(3);
                        @endphp
                        @forelse ($badges as $r)
                            <span @class([
                                'rounded-full px-2 py-0.5 text-[10px]',
                                'bg-violet-500/15 text-violet-200' => in_array($r['type'], ['interest', 'source', 'age']),
                                'bg-emerald-500/15 text-emerald-200' => $r['type'] === 'feedback' || ($r['value'] > 0 && str_starts_with($r['type'], 'adapt')),
                                'bg-rose-500/15 text-rose-200' => $r['value'] < 0 && str_starts_with($r['type'], 'adapt'),
                            ])>{{ \Illuminate\Support\Str::limit($r['label'], 38) }}</span>
                        @empty
                            <span class="rounded-full bg-white/5 px-2 py-0.5 text-[10px] text-slate-400">Свежее по времени</span>
                        @endforelse

                        @if ($shift !== 0 && abs($shift) >= 2)
                            <span class="rounded-full px-2 py-0.5 text-[10px] {{ $shift > 0 ? 'bg-emerald-500/15 text-emerald-200' : 'bg-rose-500/15 text-rose-200' }}"
                                  title="Положение изменилось из-за ваших реакций">{{ $shift > 0 ? '↑' : '↓' }} {{ abs($shift) }}</span>
                        @endif
                    </div>

                    {{-- Действия --}}
                    <div class="mt-auto flex items-center justify-between gap-2 pt-3">
                        <button type="button" wire:click="toggleExplain({{ $a->id }})" class="text-[11px] text-violet-300 hover:underline" aria-expanded="{{ $explainId === $a->id ? 'true' : 'false' }}">
                            {{ $explainId === $a->id ? 'Скрыть' : 'Почему здесь?' }}
                        </button>
                        <div class="flex items-center gap-1">
                            <button type="button" wire:click="react({{ $a->id }}, 'interesting')"
                                    aria-pressed="{{ $fbReaction === 'interesting' ? 'true' : 'false' }}" title="Интересно — показывать больше подобного"
                                    @class(['rounded-lg px-2 py-1 text-sm transition', 'bg-emerald-500/25 ring-1 ring-emerald-400/50' => $fbReaction === 'interesting', 'hover:bg-white/10' => $fbReaction !== 'interesting'])>👍<span class="sr-only">Интересно</span></button>
                            <button type="button" wire:click="react({{ $a->id }}, 'not_interesting')"
                                    title="Не интересно — скрыть и показывать реже" class="rounded-lg px-2 py-1 text-sm transition hover:bg-white/10">👎<span class="sr-only">Не интересно</span></button>
                        </div>
                    </div>

                    {{-- Разбор --}}
                    @if ($explainId === $a->id)
                        <div class="mt-3 animate-pop rounded-lg bg-night-900/70 p-3 text-xs">
                            <p class="mb-2 font-medium text-white">Из чего сложилось место #{{ $s->position }}</p>
                            <ul class="space-y-1.5">
                                @foreach ($s->reasons as $r)
                                    <li class="flex items-start justify-between gap-3" wire:key="r-{{ $a->id }}-{{ $loop->index }}">
                                        <span class="text-slate-300">{{ $r['label'] }}</span>
                                        <span class="shrink-0 tabular-nums {{ $r['value'] > 0 ? 'text-emerald-300' : ($r['value'] < 0 ? 'text-rose-300' : 'text-slate-500') }}">
                                            {{ $r['value'] > 0 ? '+' : '' }}{{ number_format($r['value'], 2, ',', '') }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                            <div class="mt-2 flex justify-between border-t border-white/10 pt-2 text-slate-300">
                                <span>Итого</span>
                                <b class="tabular-nums text-white">{{ number_format($s->score, 2, ',', '') }}</b>
                            </div>
                            @if ($useAdaptation && $s->baseScore != $s->score)
                                <p class="mt-1 text-[11px] text-slate-500">Без учёта ваших реакций: {{ number_format($s->baseScore, 2, ',', '') }} (место #{{ $s->basePosition }}).</p>
                            @endif
                            <p class="mt-2 text-[11px] text-slate-500">Знак зодиака и гороскоп на подбор новостей не влияют.</p>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>

        {{-- Ещё / счётчики --}}
        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
            <span>Показано {{ $items->count() }} из {{ $total }}@if ($hidden > 0) · скрыто вами: {{ $hidden }}@endif</span>
            @if ($items->count() < $total)
                <button type="button" wire:click="more" class="btn-ghost text-xs">Показать ещё</button>
            @endif
        </div>
    @endif

    <div wire:loading.flex wire:target="react,toggleAdaptation,resetAdaptation" class="absolute inset-0 items-center justify-center rounded-2xl bg-night-900/30">
        <span class="size-5 animate-spin rounded-full border-2 border-violet-300 border-t-transparent"></span>
    </div>
</div>
