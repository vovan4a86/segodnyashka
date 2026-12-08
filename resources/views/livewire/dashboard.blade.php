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

    {{-- Развлечения --}}
    <section class="md:col-span-2 xl:col-span-4" aria-label="Развлечения">
        <livewire:fun-tile :date="$date" wire:key="fun" />
    </section>

    {{-- Новости --}}
    <section class="md:col-span-2 xl:col-span-12" aria-label="Новости">
        <livewire:news-tile wire:key="news" />
    </section>
</div>
