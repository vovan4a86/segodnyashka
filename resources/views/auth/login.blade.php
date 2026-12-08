<x-guest-layout>
    <h1 class="mb-1 text-xl font-bold text-white">С возвращением</h1>
    <p class="mb-5 text-sm text-slate-400">Войдите, чтобы открыть свой кабинет.</p>

    <x-auth-session-status :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="password" value="Пароль" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <label for="remember_me" class="inline-flex items-center gap-2 text-sm text-slate-400">
            <input id="remember_me" type="checkbox" name="remember" class="rounded border-white/20 bg-night-900 text-violet-500 focus:ring-violet-400">
            Запомнить меня
        </label>

        <div class="flex items-center justify-between gap-3 pt-1">
            @if (Route::has('password.request'))
                <a class="text-sm text-slate-400 hover:text-white" href="{{ route('password.request') }}">Забыли пароль?</a>
            @endif
            <x-primary-button>Войти</x-primary-button>
        </div>

        <p class="border-t border-white/10 pt-4 text-center text-sm text-slate-400">
            Нет аккаунта? <a href="{{ route('register') }}" class="text-violet-300 hover:underline">Зарегистрироваться</a>
        </p>
    </form>
</x-guest-layout>
