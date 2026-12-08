<?php

namespace App\Console\Commands;

use App\Services\News\NewsRepository;
use Illuminate\Console\Command;

class RefreshNews extends Command
{
    protected $signature = 'news:refresh';
    protected $description = 'Загрузить свежие новости из RSS-источников';

    public function handle(NewsRepository $repository): int
    {
        $status = $repository->refresh();

        if ($status === null) {
            $this->warn('Обновление уже выполняется.');

            return self::SUCCESS;
        }

        $this->info("Новых статей: {$status['new']}. Источников: {$status['total_sources']}, с ошибкой: ".count($status['failures']).'.');

        foreach ($status['failures'] as $name => $reason) {
            $this->line("  ✗ {$name}: {$reason}");
        }

        return $status['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
