<!DOCTYPE html>
<html lang="ru" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('segodnyashka.name') }} — {{ config('segodnyashka.tagline') }}</title>
    <meta name="description" content="{{ config('segodnyashka.description') }}">

    <meta name="robots" content="noindex, nofollow">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-night-950 text-slate-200 antialiased">
    <div class="relative isolate overflow-hidden">
        <div class="pointer-events-none absolute inset-0 -z-10">
            <div class="absolute -top-32 left-1/4 size-[28rem] rounded-full bg-violet-600/20 blur-3xl"></div>
            <div class="absolute top-40 right-0 size-[24rem] rounded-full bg-emerald-500/10 blur-3xl"></div>
        </div>

        <header class="mx-auto flex max-w-6xl items-center justify-between px-4 py-5">
            <x-brand />
            <nav class="flex items-center gap-2">
                <a href="{{ route('login') }}" class="btn-ghost">Войти</a>
                <a href="{{ route('register') }}" class="btn-primary">Начать</a>
            </nav>
        </header>

        <main class="mx-auto max-w-6xl px-4 pb-24 pt-16 sm:pt-24">
            <div class="max-w-2xl">
                <p class="mb-4 inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1 text-xs text-slate-400">
                    <span class="size-1.5 rounded-full bg-emerald-400"></span> Личный кабинет на каждый день
                </p>
                <h1 class="text-4xl font-bold leading-tight text-white sm:text-6xl">
                    Ваш день <span class="bg-gradient-to-r from-violet-400 to-emerald-300 bg-clip-text text-transparent">на одной странице</span>
                </h1>
                <p class="mt-6 text-lg text-slate-400">
                    Привычки, календарь, новости по вашим интересам и немного развлечений —
                    плитками, как на новостном портале. Только то, что нужно вам.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="btn-primary px-6 py-3 text-base">Создать кабинет</a>
                    <a href="{{ route('login') }}" class="btn-ghost px-6 py-3 text-base">У меня есть аккаунт</a>
                </div>
                <p class="mt-6 text-xs text-slate-500">Сервис для пользователей от 18 лет.</p>
            </div>

            <div class="mt-16 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['✅', 'Привычки', 'Отмечайте выполнение по дням и смотрите историю.', 'emerald'],
                    ['📅', 'Календарь', 'Выберите день — вся страница перестроится под него.', 'sky'],
                    ['📰', 'Новости', 'Реальные публикации российских СМИ по вашим интересам.', 'slate'],
                    ['🔮', 'Развлечения', 'Гороскоп, Таро и кубик. Для настроения, не для решений.', 'violet'],
                ] as [$icon, $title, $text, $c])
                    <div class="tile">
                        <div class="text-2xl">{{ $icon }}</div>
                        <h3 class="mt-3 font-semibold text-white">{{ $title }}</h3>
                        <p class="mt-1 text-sm text-slate-400">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </main>
    </div>
</body>
</html>
