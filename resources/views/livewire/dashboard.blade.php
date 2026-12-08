{{--
    Сетка кабинета: 12 колонок на широком экране, 2 на планшете, 1 на телефоне.
    Выбранный день ($selected) принадлежит Dashboard и живёт в URL (?date=...).
    Ключ wire:key включает дату: при смене дня плитки получают актуальные данные.
--}}
<div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-12">

    {{-- Профиль + календарь --}}
    <section class="space-y-4 md:col-span-1 xl:col-span-4" aria-label="Профиль и календарь">
        <livewire:profile.profile-tile />
        <livewire:calendar-tile :date="$date" wire:key="calendar" />
    </section>

    {{-- Привычки --}}
    <section class="md:col-span-1 xl:col-span-4" aria-label="Привычки">
        <livewire:habits-tile :date="$date" wire:key="habits" />
    </section>

    {{-- Этап 5: развлечения --}}
    <section class="md:col-span-2 xl:col-span-4" aria-label="Развлечения">
        <div class="tile tile-violet">
            <div class="flex items-center justify-between">
                <h2 class="tile-title">🔮 Развлечения</h2>
                <span class="badge-fun">развлекательный контент</span>
            </div>
            <p class="mt-3 text-sm text-slate-500">Гороскоп, Таро и кубик появятся на следующих этапах.</p>
            <p class="mt-1 text-xs text-slate-600">День: {{ $selected->translatedFormat('j F Y') }}</p>
        </div>
    </section>

    {{-- Этап 4: новости --}}
    <section class="md:col-span-2 xl:col-span-12" aria-label="Новости">
        <div class="tile tile-slate">
            <h2 class="tile-title">📰 Новости для вас</h2>
            <p class="mt-3 text-sm text-slate-500">Подборка появится на следующем этапе.</p>
        </div>
    </section>
</div>
