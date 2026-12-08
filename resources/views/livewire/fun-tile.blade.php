<div class="tile tile-violet" @if ($polling) wire:poll.3s @endif>

    {{-- ===== Заголовок + пометка ===== --}}
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="tile-title">🔮 Развлечения <span class="font-normal normal-case text-slate-500">· {{ $dayTitle }}</span></h2>
        <span class="badge-fun" title="Это забава, а не прогноз и не совет">развлекательный контент</span>
    </div>

    {{-- ===== Вкладки ===== --}}
    <div class="mt-4 grid grid-cols-3 gap-1 rounded-xl bg-night-900/60 p-1" role="tablist" aria-label="Развлечения">
        @foreach (['horoscope' => '🌟 Гороскоп', 'tarot' => '🎴 Таро', 'dice' => '🎲 Кубик'] as $key => $label)
            <button type="button" role="tab" wire:click="setTab('{{ $key }}')" aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                    @class(['rounded-lg px-2 py-2 text-xs font-medium transition sm:text-sm', 'bg-violet-500/25 text-white shadow' => $tab === $key, 'text-slate-400 hover:bg-white/5 hover:text-slate-200' => $tab !== $key])>
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if ($error)
        <p class="mt-3 rounded-lg border border-rose-400/30 bg-rose-500/10 p-2.5 text-sm text-rose-200" role="alert">{{ $error }}</p>
    @endif

    {{-- ====================================================== --}}
    {{-- ГОРОСКОП + УСТАНОВКА                                    --}}
    {{-- ====================================================== --}}
    @if ($tab === 'horoscope')
        <div class="mt-4 space-y-3" role="tabpanel">
            @if (! $sign)
                <p class="rounded-xl border border-dashed border-white/10 p-4 text-center text-sm text-slate-400">Укажите дату рождения в профиле — по ней определяется знак зодиака.</p>
            @else
                @foreach ([['horoscope', $horoscope, 'Гороскоп', '🌟'], ['setting', $setting, 'Установка дня', '🧭']] as [$k, $t, $title, $icon])
                    <section class="rounded-xl border border-white/10 bg-white/[0.03] p-4" wire:key="txt-{{ $k }}-{{ $date }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-white">{{ $icon }} {{ $title }} · {{ $sign->symbol() }} {{ $sign->title() }}</h3>
                            @if ($t && $t->status === 'ready')
                                @if ($t->isOffline())
                                    <span class="rounded-full border border-amber-400/30 bg-amber-500/10 px-2 py-0.5 text-[10px] text-amber-200"
                                          title="ИИ сейчас недоступен — показан заготовленный текст">офлайн-версия</span>
                                @else
                                    <span class="rounded-full border border-violet-400/30 bg-violet-500/10 px-2 py-0.5 text-[10px] text-violet-200"
                                          title="Текст написан нейросетью">написано ИИ</span>
                                @endif
                            @endif
                        </div>

                        @if (! $t || $t->status === 'pending')
                            <div class="mt-3 space-y-2" aria-busy="true" aria-label="Текст готовится">
                                <div class="skeleton h-3 w-full"></div>
                                <div class="skeleton h-3 w-11/12"></div>
                                <div class="skeleton h-3 w-2/3"></div>
                            </div>
                            <p class="mt-2 text-[11px] text-slate-500">Текст готовится, обычно это несколько секунд…</p>
                        @else
                            <p class="mt-2 text-sm leading-relaxed text-slate-200">{{ $t->content }}</p>

                            @if ($t->isOffline())
                                @if ($kind === 'today')
                                    <div class="mt-3 flex flex-wrap items-center gap-2">
                                        <button type="button" wire:click="retry('{{ $k }}')" wire:loading.attr="disabled" wire:target="retry" class="btn-ghost !px-2.5 !py-1 text-xs">↻ Попробовать с ИИ ещё раз</button>
                                        <span class="text-[11px] text-slate-500">ИИ не ответил — это заготовка, одна и та же для знака и дня.</span>
                                    </div>
                                @else
                                    <p class="mt-3 text-[11px] text-slate-500">Для {{ $kind === 'past' ? 'прошлых' : 'будущих' }} дней используется заготовленный текст: ИИ пишет только на сегодня.</p>
                                @endif
                            @endif
                        @endif
                    </section>
                @endforeach

                <p class="text-[11px] leading-relaxed text-slate-500">
                    Тексты общие для всех, кто родился под знаком «{{ $sign->title() }}», и не опираются на ваши личные данные.
                    Это развлечение: не прогноз, не совет и не повод принимать решения.
                </p>
            @endif
        </div>
    @endif

    {{-- ====================================================== --}}
    {{-- ТАРО                                                    --}}
    {{-- ====================================================== --}}
    @if ($tab === 'tarot')
        <div class="mt-4" role="tabpanel">
            @if ($card)
                {{-- Карта вытянута --}}
                <div class="flex flex-col items-center gap-4 sm:flex-row sm:items-start">
                    <div class="[perspective:900px]" wire:key="card-{{ $date }}">
                        <div @class(['relative h-64 w-40 shrink-0 [transform-style:preserve-3d]', 'animate-flip' => $justDrawn])>
                            <div class="absolute inset-0 overflow-hidden rounded-2xl border-2 border-amber-300/60 shadow-xl shadow-black/40 [backface-visibility:hidden]"
                                 style="background: linear-gradient(160deg, hsl({{ $card['hue'] }} 55% 28%), hsl({{ ($card['hue'] + 40) % 360 }} 60% 14%));">
                                <div class="absolute inset-2 rounded-xl border border-amber-200/30"></div>
                                <div class="flex h-full flex-col items-center justify-between py-4 {{ $card['reversed'] ? 'rotate-180' : '' }}">
                                    <span class="font-serif text-sm tracking-widest text-amber-200">{{ $card['numeral'] }}</span>
                                    <span class="text-6xl drop-shadow-lg" aria-hidden="true">{{ $card['symbol'] }}</span>
                                    <span class="px-2 text-center font-serif text-sm font-semibold uppercase tracking-wider text-amber-100">{{ $card['name'] }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="min-w-0 flex-1 text-center sm:text-left">
                        <p class="text-lg font-bold text-white">{{ $card['name'] }}</p>
                        <p class="text-xs text-violet-300">{{ $card['reversed'] ? 'Перевёрнутое положение' : 'Прямое положение' }}</p>
                        <p class="mt-3 text-sm leading-relaxed text-slate-200">{{ $card['meaning'] }}</p>
                        <p class="mt-3 text-[11px] text-slate-500">
                            @if ($kind === 'today')
                                Карта дня одна: если нажать снова, вы увидите ту же. Новая — завтра.
                            @else
                                Карта, вытянутая в этот день. История сохраняется.
                            @endif
                        </p>
                    </div>
                </div>
            @elseif ($kind === 'today')
                {{-- Ещё не тянули: рубашка и кнопка --}}
                <div class="flex flex-col items-center gap-4 py-2">
                    <div class="relative h-64 w-40 overflow-hidden rounded-2xl border-2 border-amber-300/40 bg-gradient-to-br from-indigo-900 via-violet-900 to-night-900 shadow-xl shadow-black/40">
                        <div class="absolute inset-2 rounded-xl border border-amber-200/30"></div>
                        <div class="absolute inset-0 grid place-items-center">
                            <svg viewBox="0 0 100 100" class="size-24 text-amber-200/50" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.2">
                                <circle cx="50" cy="50" r="38"/><circle cx="50" cy="50" r="26"/>
                                <path d="M50 12 L50 88 M12 50 L88 50 M23 23 L77 77 M77 23 L23 77"/>
                                <circle cx="50" cy="50" r="5" fill="currentColor"/>
                            </svg>
                        </div>
                    </div>
                    <button type="button" wire:click="drawCard" wire:loading.attr="disabled" wire:target="drawCard" class="btn-primary">
                        <span wire:loading.remove wire:target="drawCard">🎴 Вытянуть карту дня</span>
                        <span wire:loading wire:target="drawCard">Тасуем…</span>
                    </button>
                    <p class="max-w-sm text-center text-[11px] text-slate-500">Одна карта в день из 22 старших арканов. Выпавшая карта сохраняется до конца дня — перетянуть её нельзя.</p>
                </div>
            @elseif ($kind === 'past')
                <div class="rounded-xl border border-dashed border-white/10 p-6 text-center">
                    <p class="text-3xl">🕰️</p>
                    <p class="mt-2 text-sm text-slate-300">В этот день карта не вытягивалась.</p>
                    <p class="mt-1 text-xs text-slate-500">Вытянуть карту можно только в сам день — мы не подставляем её задним числом.</p>
                </div>
            @else
                <div class="rounded-xl border border-dashed border-white/10 p-6 text-center">
                    <p class="text-3xl">🔒</p>
                    <p class="mt-2 text-sm text-slate-300">Этот день ещё не наступил.</p>
                    <p class="mt-1 text-xs text-slate-500">Карта вытягивается в сам день.</p>
                </div>
            @endif
        </div>
    @endif

    {{-- ====================================================== --}}
    {{-- КУБИК                                                   --}}
    {{-- ====================================================== --}}
    @if ($tab === 'dice')
        @php
            // Расположение точек на гранях 1–6 (сетка 3×3, клетки 0–8)
            $pips = [1 => [4], 2 => [0, 8], 3 => [0, 4, 8], 4 => [0, 2, 6, 8], 5 => [0, 2, 4, 6, 8], 6 => [0, 2, 3, 5, 6, 8]];
            $shown = $lastRoll ?? ($diceHistory[0] ?? null);
        @endphp
        <div class="mt-4 flex flex-col items-center gap-4" role="tabpanel">
            @if ($shown)
                <div wire:key="die-{{ $diceCount }}" @class(['grid size-24 grid-cols-3 grid-rows-3 gap-1.5 rounded-2xl border border-white/20 bg-gradient-to-br from-white to-slate-200 p-3 shadow-xl shadow-black/40', 'animate-roll' => $lastRoll !== null])
                     role="img" aria-label="Выпало {{ $shown }}">
                    @for ($c = 0; $c < 9; $c++)
                        <span @class(['rounded-full', 'bg-night-900' => in_array($c, $pips[$shown], true)])></span>
                    @endfor
                </div>
                <p class="text-sm text-slate-300" aria-live="polite">Выпало: <b class="text-xl text-white">{{ $shown }}</b></p>
            @else
                <div class="grid size-24 place-items-center rounded-2xl border border-dashed border-white/20 text-4xl text-slate-500" aria-hidden="true">🎲</div>
                <p class="text-sm text-slate-400">Пока ни одного броска.</p>
            @endif

            @if ($kind === 'today')
                <button type="button" wire:click="roll" wire:loading.attr="disabled" wire:target="roll" class="btn-primary">
                    <span wire:loading.remove wire:target="roll">🎲 Бросить кубик</span>
                    <span wire:loading wire:target="roll">Катится…</span>
                </button>
                <p class="max-w-sm text-center text-[11px] text-slate-500">Обычный кубик (d6). Бросать можно сколько угодно раз, результат случайный. Показываются последние {{ \App\Services\Fun\EntertainmentService::DICE_HISTORY }} бросков дня.</p>
            @elseif ($kind === 'past')
                <p class="text-xs text-slate-500">За прошлые дни кубик не бросают — здесь только сохранённая история.</p>
            @else
                <p class="text-xs text-slate-500">Этот день ещё не наступил — бросать кубик пока нельзя.</p>
            @endif

            @if ($diceHistory)
                <div class="w-full border-t border-white/10 pt-3">
                    <p class="mb-2 text-center text-[11px] text-slate-500">История дня (всего бросков: {{ $diceCount }})</p>
                    <ul class="flex flex-wrap justify-center gap-1.5">
                        @foreach ($diceHistory as $i => $v)
                            <li class="grid size-8 place-items-center rounded-lg bg-white/10 text-sm font-semibold text-white {{ $i === 0 ? 'ring-1 ring-violet-400' : '' }}" wire:key="h-{{ $i }}-{{ $v }}">{{ $v }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    {{-- Общий дисклеймер --}}
    <p class="mt-4 border-t border-white/10 pt-3 text-[11px] text-slate-500">
        🎭 Гороскоп, Таро, «установка дня» и кубик — развлечение. Они не предсказывают будущее и не заменяют советы специалистов.
    </p>
</div>
