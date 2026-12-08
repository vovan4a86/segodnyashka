<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Support\ServiceProvider;

class SegodnyashkaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Только русский язык (даты: «5 марта 1990»).
        Carbon::setLocale('ru');
        setlocale(LC_TIME, 'ru_RU.UTF-8', 'ru_RU', 'Russian');
    }
}
