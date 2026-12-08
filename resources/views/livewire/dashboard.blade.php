{{--
    Сетка кабинета. 12 колонок на широком экране, 2 на планшете, 1 на телефоне.
    Ячейки помечены комментариями — на следующих этапах в них встают плитки.
--}}
<div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-12">

    {{-- Профиль --}}
    <section class="md:col-span-1 xl:col-span-4" aria-label="Профиль">
        <livewire:profile.profile-tile />
    </section>

    {{-- Этап 3: календарь + привычки --}}
    <section class="md:col-span-1 xl:col-span-4" aria-label="Календарь и привычки">
        <div class="tile tile-sky">
            <h2 class="tile-title">📅 Календарь</h2>
            <p class="mt-3 text-sm text-slate-500">Появится на следующем этапе.</p>
        </div>
        <div class="tile tile-emerald mt-4">
            <h2 class="tile-title">✅ Привычки</h2>
            <p class="mt-3 text-sm text-slate-500">Появятся на следующем этапе.</p>
        </div>
    </section>

    {{-- Этап 5: развлечения --}}
    <section class="md:col-span-2 xl:col-span-4" aria-label="Развлечения">
        <div class="tile tile-violet">
            <div class="flex items-center justify-between">
                <h2 class="tile-title">🔮 Развлечения</h2>
                <span class="badge-fun">развлекательный контент</span>
            </div>
            <p class="mt-3 text-sm text-slate-500">Гороскоп, Таро и кубик появятся на следующих этапах.</p>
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
