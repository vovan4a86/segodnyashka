<?php

namespace App\Services\News;

use App\Models\NewsArticle;

/** Статья + итоговая оценка + разбор вклада каждого фактора. */
final class ScoredArticle
{
    /**
     * @param  array<int, array{type:string, label:string, value:float}>  $reasons  все факторы со знаком
     * @param  array<int, string>  $topics  slug'и интересов, с которыми статья совпала
     */
    public function __construct(
        public readonly NewsArticle $article,
        public readonly float $score,
        public readonly array $reasons,
        public readonly array $topics,
        public readonly float $baseScore,   // без адаптации
        public ?int $position = null,       // место с адаптацией
        public ?int $basePosition = null,   // место без адаптации
    ) {
    }

    /** Насколько адаптация подвинула статью: + вверх, − вниз. */
    public function shift(): int
    {
        return ($this->basePosition ?? 0) - ($this->position ?? 0);
    }
}
