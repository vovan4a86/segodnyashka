<!DOCTYPE html>
<html lang="ru" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Настройки аккаунта — {{ config('segodnyashka.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <meta name="robots" content="noindex, nofollow">
    @livewireStyles
</head>
<body class="min-h-screen bg-night-950 text-slate-200 antialiased">
    <header class="border-b border-white/5">
        <div class="mx-auto flex max-w-3xl items-center justify-between px-4 py-3">
            <x-brand />
            <a href="{{ route('dashboard') }}" class="btn-ghost">← К кабинету</a>
        </div>
    </header>

    <main class="mx-auto max-w-3xl space-y-4 px-4 py-6">
        <h1 class="text-2xl font-bold text-white">Настройки аккаунта</h1>

        <section class="tile tile-sky">
            @include('profile.partials.update-profile-information-form')
        </section>

        <section class="tile tile-emerald">
            @include('profile.partials.update-password-form')
        </section>

        <section class="tile tile-slate">
            @include('profile.partials.delete-user-form')
        </section>
    </main>

    {{-- Alpine.js поставляется вместе со скриптами Livewire. Без них не откроется
         модальное окно подтверждения удаления аккаунта (компонент Breeze <x-modal>). --}}
    @livewireScripts
</body>
</html>
