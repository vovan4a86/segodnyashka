<?php

namespace App\Jobs;

use App\Services\News\NewsRepository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Foundation\Queue\Queueable;

/** Фоновое обновление ленты. Уникальное: два одновременно не запускаются. */
class RefreshNewsJob implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 60;
    public int $uniqueFor = 120;

    public function handle(NewsRepository $repository): void
    {
        $repository->refresh();
    }
}
