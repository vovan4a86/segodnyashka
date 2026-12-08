<?php

namespace App\Services\News;

use App\Models\AdaptationWeight;
use App\Models\Interest;
use App\Models\NewsArticle;
use App\Models\NewsFeedback;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Прозрачное ранжирование. Каждая статья получает оценку и список причин,
 * из которых оценка собрана — их же видит пользователь.
 *
 * Факторы:
 *  1) interest   — совпадение ключевых слов интересов с заголовком/описанием;
 *  2) source     — источник тематически близок к интересу;
 *  3) age        — мягкий бонус по возрастной группе (не фильтр);
 *  4) freshness  — свежесть;
 *  5) adaptation — веса из реакций «интересно / не интересно».
 *
 * Знак зодиака в новостях НЕ используется — это развлечение.
 */
class NewsRanker
{
    /**
     * @return array{items: Collection<int, ScoredArticle>, hidden: int, weights: array}
     */
    public function rank(User $user, bool $withAdaptation = true): array
    {
        $profile = $user->ensureProfile();
        $interests = $profile->interests()->get();
        $age = $profile->age();

        $cfg = config('ranking');
        $maxAgeDays = (int) config('news.max_age_days', 7);

        // Реакции пользователя: «не интересно» скрывает карточку, «интересно» помечает.
        $feedback = NewsFeedback::where('user_id', $user->id)->pluck('reaction', 'news_article_id');

        $weights = $this->loadWeights($user);

        $candidates = NewsArticle::where('published_at', '>=', now()->subDays($maxAgeDays))
            ->orderByDesc('published_at')
            ->limit($cfg['candidates_limit'])
            ->get();

        $hidden = 0;
        $scored = [];

        foreach ($candidates as $article) {
            if (($feedback[$article->id] ?? null) === NewsFeedback::NOT_INTERESTING) {
                $hidden++;

                continue;
            }

            $scored[] = $this->score($article, $interests, $age, $weights, $feedback[$article->id] ?? null, $withAdaptation, $cfg, $maxAgeDays);
        }

        // Позиции «без адаптации» и «с адаптацией» — для показа сдвигов.
        $byBase = collect($scored)->sortByDesc(fn (ScoredArticle $s) => $s->baseScore)->values();
        $baseOrder = $byBase->mapWithKeys(fn ($s, $i) => [$s->article->id => $i + 1]);

        $sorted = collect($scored)
            ->sort(function (ScoredArticle $a, ScoredArticle $b) {
                return [$b->score, $b->article->published_at?->timestamp ?? 0]
                    <=> [$a->score, $a->article->published_at?->timestamp ?? 0];
            })
            ->values();

        $sorted = $this->diversify($sorted, $cfg);

        foreach ($sorted as $i => $s) {
            $s->position = $i + 1;
            $s->basePosition = $baseOrder[$s->article->id] ?? null;
        }

        return ['items' => $sorted, 'hidden' => $hidden, 'weights' => $weights];
    }

    private function score(
        NewsArticle $article,
        Collection $interests,
        ?int $age,
        array $weights,
        ?string $reaction,
        bool $withAdaptation,
        array $cfg,
        int $maxAgeDays,
    ): ScoredArticle {
        $reasons = [];
        $topics = [];
        $base = 0.0;

        $title = mb_strtolower($article->title);
        $summary = mb_strtolower((string) $article->summary);
        $sourceName = $article->source;

        // 1) Интересы пользователя
        foreach ($interests as $interest) {
            $hits = [];
            $points = 0.0;

            foreach ((array) $interest->keywords as $kw) {
                $kw = mb_strtolower($kw);

                if ($kw !== '' && str_contains($title, $kw)) {
                    $points += $cfg['interest_per_hit'] * $cfg['title_multiplier'];
                    $hits[] = $kw;
                } elseif ($kw !== '' && str_contains($summary, $kw)) {
                    $points += $cfg['interest_per_hit'] * $cfg['summary_multiplier'];
                    $hits[] = $kw;
                }
            }

            $points = min($points, $cfg['interest_topic_cap']);

            // Источник, «заточенный» под эту тему
            $sourceBonus = 0.0;
            if ($this->sourceCoversTopic($sourceName, $interest->slug)) {
                $sourceBonus = $cfg['source_topic_bonus'];
            }

            // Тема засчитывается только при реальном совпадении слов; бонус источника — надбавка к нему.
            if ($points > 0) {
                $topics[] = $interest->slug;
                $reasons[] = [
                    'type' => 'interest',
                    'label' => 'Интерес «'.$interest->title.'»: найдено «'.implode('», «', array_slice($hits, 0, 3)).'»',
                    'value' => round($points, 2),
                    'topic' => $interest->slug,
                ];
                $base += $points;

                if ($sourceBonus > 0) {
                    $reasons[] = [
                        'type' => 'source',
                        'label' => 'Источник «'.$sourceName.'» пишет на тему «'.$interest->title.'»',
                        'value' => round($sourceBonus, 2),
                    ];
                    $base += $sourceBonus;
                }
            }
        }

        // 2) Возраст — мягкий бонус, только если тема уже совпала с интересом
        //    (возраст не приводит в ленту то, что человеку не интересно)
        if ($age !== null && $topics !== []) {
            foreach ($cfg['age_groups'] as $group) {
                if ($age <= $group['max_age']) {
                    $common = array_values(array_intersect($topics, $group['topics']));
                    if ($common !== []) {
                        $reasons[] = [
                            'type' => 'age',
                            'label' => 'Надбавка по возрасту ('.$group['label'].'): наша настройка, не статистика',
                            'value' => $group['bonus'],
                        ];
                        $base += $group['bonus'];
                    }
                    break;
                }
            }
        }

        // 3) Свежесть
        if ($article->published_at) {
            $ageDays = $article->published_at->diffInHours(now(), true) / 24;
            $fresh = max(0.0, 1 - $ageDays / max(1, $maxAgeDays)) * $cfg['freshness_max'];
            $fresh = round($fresh, 2);

            if ($fresh > 0.05) {
                $reasons[] = ['type' => 'freshness', 'label' => 'Свежая публикация', 'value' => $fresh];
                $base += $fresh;
            }
        }

        // 4) Адаптация (отделена от базы, чтобы показывать «до/после»)
        $adapt = 0.0;
        $adaptReasons = [];

        if ($withAdaptation) {
            [$adapt, $adaptReasons] = $this->adaptation($article, $topics, $weights, $cfg['adaptation']);

            if ($reaction === NewsFeedback::INTERESTING) {
                $adaptReasons[] = ['type' => 'feedback', 'label' => 'Вы отметили эту новость как «интересно»', 'value' => 0.0];
            }
        }

        $reasons = array_merge($reasons, $adaptReasons);

        return new ScoredArticle(
            article: $article,
            score: round($base + $adapt, 3),
            reasons: $reasons,
            topics: array_values(array_unique($topics)),
            baseScore: round($base, 3),
        );
    }

    /** @return array{0: float, 1: array} */
    private function adaptation(NewsArticle $article, array $topics, array $weights, array $cfg): array
    {
        $total = 0.0;
        $reasons = [];

        foreach (array_unique($topics) as $slug) {
            $w = $weights[AdaptationWeight::KIND_TOPIC][$slug] ?? 0.0;
            if (abs($w) >= 0.01) {
                $v = round($w * $cfg['topic_factor'], 2);
                $total += $v;
                $reasons[] = [
                    'type' => 'adapt_topic',
                    'label' => ($w > 0 ? 'Вы часто отмечали «интересно» в теме' : 'Вы часто отмечали «не интересно» в теме').' «'.$this->topicTitle($slug).'»',
                    'value' => $v,
                ];
            }
        }

        $w = $weights[AdaptationWeight::KIND_SOURCE][mb_strtolower($article->source)] ?? 0.0;
        if (abs($w) >= 0.01) {
            $v = round($w * $cfg['source_factor'], 2);
            $total += $v;
            $reasons[] = [
                'type' => 'adapt_source',
                'label' => ($w > 0 ? 'Вам нравятся материалы источника «' : 'Вам реже нравятся материалы источника «').$article->source.'»',
                'value' => $v,
            ];
        }

        $kwSum = 0.0;
        $kwHits = [];
        $text = mb_strtolower($article->title);
        foreach ($weights[AdaptationWeight::KIND_KEYWORD] ?? [] as $kw => $kwWeight) {
            if (abs($kwWeight) >= 0.01 && str_contains($text, (string) $kw)) {
                $kwSum += $kwWeight;
                $kwHits[] = $kw;
            }
        }
        if ($kwHits !== []) {
            $v = round(max(-$cfg['cap'], min($cfg['cap'], $kwSum)) * $cfg['keyword_factor'], 2);
            $total += $v;
            $reasons[] = [
                'type' => 'adapt_keyword',
                'label' => 'Слова из ваших реакций: «'.implode('», «', array_slice($kwHits, 0, 3)).'»',
                'value' => $v,
            ];
        }

        return [$total, $reasons];
    }

    /**
     * Разнообразие: в верхней части ленты не больше N подряд из одного источника.
     * Лишние уезжают ниже, а не пропадают.
     */
    private function diversify(Collection $sorted, array $cfg): Collection
    {
        $limit = $cfg['max_per_source_in_top'];
        $top = $cfg['top_size'];

        $result = [];
        $postponed = [];
        $counts = [];

        foreach ($sorted as $s) {
            $src = $s->article->source;

            if (count($result) < $top && ($counts[$src] ?? 0) >= $limit) {
                $postponed[] = $s;

                continue;
            }

            $result[] = $s;
            $counts[$src] = ($counts[$src] ?? 0) + 1;
        }

        return collect(array_merge($result, $postponed));
    }

    /** @return array{topic: array<string,float>, source: array<string,float>, keyword: array<string,float>} */
    public function loadWeights(User $user): array
    {
        $out = [
            AdaptationWeight::KIND_TOPIC => [],
            AdaptationWeight::KIND_SOURCE => [],
            AdaptationWeight::KIND_KEYWORD => [],
        ];

        $halfLife = (int) config('ranking.adaptation.decay_days', 30);
        $now = CarbonImmutable::now();

        foreach (AdaptationWeight::where('user_id', $user->id)->get() as $row) {
            $w = (float) $row->weight;

            // Затухание: чем дольше вес не обновлялся, тем он слабее (период полураспада).
            if ($halfLife > 0 && $row->updated_at) {
                $days = $row->updated_at->diffInDays($now, true);
                $w *= 0.5 ** ($days / $halfLife);
            }

            $out[$row->kind][$row->key] = $w;
        }

        return $out;
    }

    private function sourceCoversTopic(string $source, string $slug): bool
    {
        foreach (config('news.feeds', []) as $feed) {
            if ($feed['name'] === $source) {
                return in_array($slug, $feed['topics'] ?? [], true);
            }
        }

        return false;
    }

    private function topicTitle(string $slug): string
    {
        static $titles = null;
        $titles ??= Interest::pluck('title', 'slug')->all();

        return $titles[$slug] ?? $slug;
    }
}
