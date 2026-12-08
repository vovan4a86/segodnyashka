<?php

namespace App\Services\News;

use App\Models\NewsArticle;
use Illuminate\Support\Facades\Cache;

/**
 * Обновляет таблицу news_articles из RSS и хранит статус последнего обновления.
 * Страница читает только из БД: внешние источники на каждый рендер не дёргаются.
 */
class NewsRepository
{
    public const STATUS_KEY = 'news:status';
    public const LOCK_KEY = 'news:refresh-lock';

    public function __construct(private readonly RssFetcher $fetcher)
    {
    }

    /**
     * Обновляет ленту. Не чаще одного раза за раз (замок на 2 минуты).
     *
     * @return array{ok:bool, new:int, failures:array<string,string>, total_sources:int, at:string}|null
     *         null — обновление уже идёт в другом процессе
     */
    public function refresh(): ?array
    {
        $lock = Cache::lock(self::LOCK_KEY, 120);

        if (! $lock->get()) {
            return null;
        }

        try {
            $result = $this->fetcher->fetchAll();
            $new = $this->store($result);

            $status = [
                // ok = хотя бы один источник ответил
                'ok' => ! $result->allFailed(),
                'new' => $new,
                'failures' => $result->failures,
                'total_sources' => $result->sourcesTotal,
                'at' => now()->toIso8601String(),
            ];

            // Время последнего УСПЕШНОГО обновления храним отдельно.
            if ($status['ok']) {
                $status['last_ok_at'] = $status['at'];
            } else {
                $status['last_ok_at'] = Cache::get(self::STATUS_KEY)['last_ok_at'] ?? null;
            }

            Cache::forever(self::STATUS_KEY, $status);

            return $status;
        } finally {
            $lock->release();
        }
    }

    public function status(): ?array
    {
        return Cache::get(self::STATUS_KEY);
    }

    /** Данные устарели: обновлений не было дольше cache_minutes. */
    public function isStale(): bool
    {
        $last = $this->status()['at'] ?? null;

        return $last === null
            || now()->diffInMinutes(\Carbon\Carbon::parse($last), true) >= (int) config('news.cache_minutes', 20);
    }

    private function store(FeedFetchResult $result): int
    {
        $maxAge = now()->subDays((int) config('news.max_age_days', 7));
        $new = 0;

        foreach ($result->items as $item) {
            // Слишком старые не берём. Без даты — берём (дата = момент загрузки).
            if ($item->publishedAt !== null && $item->publishedAt->lt($maxAge)) {
                continue;
            }

            $hash = sha1(mb_strtolower($item->url));

            $article = NewsArticle::firstOrNew(['url_hash' => $hash]);
            $isNew = ! $article->exists;

            $article->fill([
                'title' => mb_substr($item->title, 0, 500),
                'source' => mb_substr($item->source, 0, 128),
                'url' => mb_substr($item->url, 0, 2048),
                'summary' => $item->summary,
                'published_at' => $item->publishedAt ?? $article->published_at ?? now(),
                'fetched_at' => now(),
            ])->save();

            $new += $isNew ? 1 : 0;
        }

        // Чистим то, что старше окна и на что нет реакций пользователей.
        NewsArticle::where('published_at', '<', $maxAge->subDays(3))
            ->whereDoesntHave('feedback')
            ->delete();

        return $new;
    }
}
