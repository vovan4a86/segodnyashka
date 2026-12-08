<!DOCTYPE html>
<html lang="ru" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ config('segodnyashka.description') }}">
    <meta name="theme-color" content="#0b0d17">
    <title>{{ $title ?? config('segodnyashka.name') }}</title>

    <meta name="robots" content="noindex, nofollow">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-night-950 text-slate-200 antialiased">
    <div class="pointer-events-none fixed inset-0 -z-10">
        <div class="absolute -top-40 left-1/4 size-[32rem] rounded-full bg-violet-600/10 blur-3xl"></div>
        <div class="absolute bottom-0 right-0 size-[28rem] rounded-full bg-emerald-500/5 blur-3xl"></div>
    </div>

    <header class="sticky top-0 z-30 border-b border-white/5 bg-night-950/80 backdrop-blur">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-3">
            <x-brand />

            @auth
                <div class="flex items-center gap-2">
                    <span class="hidden text-sm text-slate-400 sm:inline">{{ auth()->user()->name }}</span>
                    <a href="{{ route('profile.edit') }}" wire:navigate class="btn-ghost" title="Настройки аккаунта">⚙<span class="sr-only">Настройки аккаунта</span></a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn-ghost">Выйти</button>
                    </form>
                </div>
            @endauth
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6">
        {{ $slot }}
    </main>

    <footer class="mx-auto max-w-7xl px-4 pb-10 pt-4 text-xs text-slate-500">
        <p>{{ config('segodnyashka.disclaimers.entertainment') }}</p>
        <p class="mt-1">{{ config('segodnyashka.disclaimers.news') }}</p>
    </footer>

    {{-- Тосты --}}
    <div x-data="{ show: false, message: '' }"
         x-on:notify.window="message = $event.detail.message; show = true; setTimeout(() => show = false, 2800)"
         x-cloak
         class="pointer-events-none fixed inset-x-0 bottom-4 z-50 flex justify-center px-4">
        <div x-show="show" x-transition.opacity.duration.200ms
             class="rounded-xl border border-white/10 bg-night-800 px-4 py-2 text-sm text-white shadow-xl"
             role="status" aria-live="polite" x-text="message"></div>
    </div>

    @livewireScripts
</body>
</html>
