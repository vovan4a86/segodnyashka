<!DOCTYPE html>
<html lang="ru" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ config('segodnyashka.description') }}">
    <title>{{ config('segodnyashka.name') }}</title>

    <meta name="robots" content="noindex, nofollow">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-night-950 text-slate-200 antialiased">
    <div class="pointer-events-none fixed inset-0 -z-10">
        <div class="absolute -top-32 left-1/3 size-[28rem] rounded-full bg-violet-600/15 blur-3xl"></div>
        <div class="absolute bottom-0 right-1/4 size-[22rem] rounded-full bg-emerald-500/10 blur-3xl"></div>
    </div>

    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
        <x-brand class="mb-6" />

        <div class="tile tile-violet w-full max-w-md">
            {{ $slot }}
        </div>

        <p class="mt-6 text-xs text-slate-500">Сервис для пользователей от 18 лет.</p>
    </div>
</body>
</html>
