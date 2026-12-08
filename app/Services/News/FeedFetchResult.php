<?php

namespace App\Services\News;

/** Итог загрузки всех источников: что получили и какие источники не ответили. */
final class FeedFetchResult
{
    /**
     * @param  array<int, FeedItem>  $items
     * @param  array<string, string>  $failures  [название источника => причина]
     */
    public function __construct(
        public readonly array $items,
        public readonly array $failures,
        public readonly int $sourcesTotal,
    ) {
    }

    public function allFailed(): bool
    {
        return $this->sourcesTotal > 0 && count($this->failures) === $this->sourcesTotal;
    }
}
