<x-guest-layout>
    <h1 class="mb-1 text-xl font-bold text-white">Создать кабинет</h1>
    <p class="mb-5 text-sm text-slate-400">Займёт минуту. Дату рождения и интересы укажете на следующем шаге.</p>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="name" value="Имя" />
            <x-text-input id="name" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="password" value="Пароль" />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Повторите пароль" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5" />
        </div>

        <label for="adult" class="flex items-start gap-2 text-sm text-slate-400">
            <input id="adult" type="checkbox" name="adult" value="1" required @checked(old('adult'))
                   class="mt-0.5 rounded border-white/20 bg-night-900 text-violet-500 focus:ring-violet-400">
            <span>Мне исполнилось 18 лет</span>
        </label>
        <x-input-error :messages="$errors->get('adult')" class="mt-1.5" />

        <div class="flex items-center justify-between gap-3 pt-1">
            <a class="text-sm text-slate-400 hover:text-white" href="{{ route('login') }}">Уже есть аккаунт?</a>
            <x-primary-button>Зарегистрироваться</x-primary-button>
        </div>
    </form>
</x-guest-layout>
