<?php

namespace App\Services\News;

use Carbon\CarbonImmutable;

/** Нормализованная новость из RSS. Только то, что реально есть в ленте. */
final class FeedItem
{
    public function __construct(
        public readonly string $title,
        public readonly string $url,
        public readonly string $source,
        public readonly ?string $summary,
        public readonly ?CarbonImmutable $publishedAt,
    ) {
    }
}
