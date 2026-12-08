<?php

use Illuminate\Support\Facades\Schedule;

// Новости: раз в 20 минут. На shared-хостинге нужен cron:
// * * * * * php /path/to/project/artisan schedule:run >> /dev/null 2>&1
Schedule::command('news:refresh')->everyTenMinutes()->withoutOverlapping()->runInBackground();
