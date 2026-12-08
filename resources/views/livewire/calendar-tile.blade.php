<div class="tile tile-sky" x-data
     x-on:keydown.arrow-left.prevent="$wire.select('{{ \Carbon\CarbonImmutable::parse($date)->subDay()->toDateString() }}')"
     x-on:keydown.arrow-right.prevent="$wire.select('{{ \Carbon\CarbonImmutable::parse($date)->addDay()->toDateString() }}')"
     x-on:keydown.arrow-up.prevent="$wire.select('{{ \Carbon\CarbonImmutable::parse($date)->subWeek()->toDateString() }}')"
     x-on:keydown.arrow-down.prevent="$wire.select('{{ \Carbon\CarbonImmutable::parse($date)->addWeek()->toDateString() }}')">

    <div class="flex items-center justify-between gap-2">
        <h2 class="tile-title">📅 Календарь</h2>
        <button type="button" wire:click="goToday" @disabled($isToday) class="btn-ghost !px-2.5 !py-1.5 text-xs">Сегодня</button>
    </div>

    {{-- Месяц + навигация --}}
    <div class="mt-4 flex items-center justify-between">
        <button type="button" wire:click="prevMonth" class="btn-ghost !px-2.5 !py-1.5" aria-label="Предыдущий месяц">‹</button>
        <p class="font-semibold text-white" aria-live="polite">{{ $monthTitle }}</p>
        <button type="button" wire:click="nextMonth" class="btn-ghost !px-2.5 !py-1.5" aria-label="Следующий месяц">›</button>
    </div>

    {{-- Дни недели --}}
    <div class="mt-3 grid grid-cols-7 gap-1 text-center text-[11px] uppercase tracking-wide text-slate-500" aria-hidden="true">
        @foreach ($weekdays as $wd)
            <span>{{ $wd }}</span>
        @endforeach
    </div>

    {{-- Сетка. На телефоне без раскрытия показываем только неделю выбранного дня. --}}
    <div class="mt-1 space-y-1" role="grid" aria-label="Календарь на {{ $monthTitle }}">
        @foreach ($weeks as $wi => $week)
            <div class="grid-cols-7 gap-1 {{ ($expanded || $wi === $selectedWeekIndex) ? 'grid' : 'hidden md:grid' }}" role="row" wire:key="week-{{ $month }}-{{ $wi }}">
                @foreach ($week as $cell)
                    @php
                        $r = $cell['ratio'];
                        $ring = match (true) {
                            $r === null => 'ring-transparent',
                            $r >= 1 => 'ring-emerald-400/80',
                            $r > 0 => 'ring-amber-400/70',
                            default => 'ring-white/10',
                        };
                    @endphp
                    <button type="button" role="gridcell"
                            wire:click="select('{{ $cell['date'] }}')"
                            wire:key="day-{{ $cell['date'] }}"
                            aria-label="{{ \App\Support\RuDate::full(\Carbon\CarbonImmutable::parse($cell['date'])) }}@if($cell['total']), выполнено {{ $cell['done'] }} из {{ $cell['total'] }}@endif"
                            aria-current="{{ $cell['is_today'] ? 'date' : 'false' }}"
                            aria-selected="{{ $cell['is_selected'] ? 'true' : 'false' }}"
                            @class([
                                'relative flex aspect-square min-h-9 flex-col items-center justify-center rounded-xl text-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-300',
                                'bg-sky-500 font-bold text-white shadow-lg shadow-sky-900/40' => $cell['is_selected'],
                                'hover:bg-white/10' => ! $cell['is_selected'],
                                'text-slate-600' => ! $cell['in_month'] && ! $cell['is_selected'],
                                'text-slate-200' => $cell['in_month'] && ! $cell['is_selected'],
                                'ring-1 ring-inset '.$ring => ! $cell['is_selected'] && $r !== null,
                                'outline outline-1 outline-sky-300/60' => $cell['is_today'] && ! $cell['is_selected'],
                            ])>
                        <span>{{ $cell['day'] }}</span>
                        @if ($cell['total'] > 0 && ! $cell['is_future'])
                            <span class="mt-0.5 flex gap-0.5" aria-hidden="true">
                                @for ($i = 0; $i < min($cell['total'], 4); $i++)
                                    <span @class(['size-1 rounded-full', 'bg-emerald-300' => $i < $cell['done'] && ! $cell['is_selected'], 'bg-white' => $i < $cell['done'] && $cell['is_selected'], 'bg-white/25' => $i >= $cell['done']])></span>
                                @endfor
                            </span>
                        @endif
                    </button>
                @endforeach
            </div>
        @endforeach
    </div>

    {{-- Раскрытие полной сетки — только на телефоне --}}
    <button type="button" wire:click="toggleExpanded" class="mt-3 w-full rounded-lg py-1.5 text-center text-xs text-slate-400 hover:bg-white/5 md:hidden">
        {{ $expanded ? 'Свернуть до недели ▲' : 'Показать весь месяц ▼' }}
    </button>

    {{-- Выбранный день --}}
    <div class="mt-4 rounded-xl bg-white/5 p-3 text-sm">
        <p class="text-xs text-slate-500">Выбранный день</p>
        <p class="font-medium text-white first-letter:uppercase">{{ $selectedTitle }}</p>
        @if ($isToday)
            <p class="mt-0.5 text-xs text-sky-300">Это сегодня</p>
        @endif
    </div>

    {{-- Легенда --}}
    <ul class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-slate-500">
        <li class="flex items-center gap-1.5"><span class="size-2 rounded-full ring-1 ring-emerald-400/80"></span>всё выполнено</li>
        <li class="flex items-center gap-1.5"><span class="size-2 rounded-full ring-1 ring-amber-400/70"></span>частично</li>
        <li class="flex items-center gap-1.5"><span class="size-2 rounded-full ring-1 ring-white/20"></span>не выполнено</li>
    </ul>

    <div wire:loading.flex wire:target="select,prevMonth,nextMonth,goToday" class="absolute inset-0 items-center justify-center rounded-2xl bg-night-900/40">
        <span class="size-5 animate-spin rounded-full border-2 border-sky-300 border-t-transparent"></span>
    </div>
</div>
