<?php

namespace App\Services\News;

use App\Models\AdaptationWeight;
use App\Models\Interest;
use App\Models\NewsArticle;
use App\Models\NewsFeedback;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Обучение по реакциям «интересно» / «не интересно» и сброс обучения.
 *
 * Реакция сдвигает веса: темы статьи, её источника и нескольких ключевых слов.
 * Веса ограничены [-cap; +cap]. Повторная реакция на ту же статью сначала
 * откатывает прежний сдвиг, потом применяет новый — поэтому «передумать» можно.
 */
class AdaptationService
{
    /** Слова, которые не несут смысла для адаптации. */
    private const STOP = [
        'после', 'перед', 'более', 'около', 'через', 'почти', 'будет', 'стало', 'могут', 'может',
        'этого', 'этой', 'того', 'тому', 'всех', 'меня', 'тебя', 'своей', 'своих', 'которые', 'который',
        'которая', 'которых', 'россии', 'россия', 'россии,', 'сообщил', 'сообщила', 'сообщили', 'заявил',
        'заявила', 'заявили', 'рассказал', 'рассказала', 'новости', 'новый', 'новая', 'новые', 'новых',
        'также', 'чтобы', 'когда', 'только', 'очень', 'между', 'против', 'после', 'этом', 'этих',
    ];

    /** Применяет реакцию. null = снять реакцию. Возвращает итоговую реакцию. */
    public function react(User $user, int $articleId, ?string $reaction): ?string
    {
        if ($reaction !== null && ! in_array($reaction, [NewsFeedback::INTERESTING, NewsFeedback::NOT_INTERESTING], true)) {
            throw new \InvalidArgumentException('Неизвестная реакция.');
        }

        $article = NewsArticle::findOrFail($articleId);

        return DB::transaction(function () use ($user, $article, $reaction) {
            $existing = NewsFeedback::where('user_id', $user->id)->where('news_article_id', $article->id)->first();

            // Повторный клик по той же кнопке = снять реакцию.
            if ($existing && $existing->reaction === $reaction) {
                $reaction = null;
            }

            // Откатываем прежний вклад этой статьи.
            if ($existing) {
                $this->apply($user, $article, $existing->reaction, -1);
            }

            if ($reaction === null) {
                $existing?->delete();

                return null;
            }

            NewsFeedback::updateOrCreate(
                ['user_id' => $user->id, 'news_article_id' => $article->id],
                ['reaction' => $reaction],
            );
            $this->apply($user, $article, $reaction, 1);

            return $reaction;
        });
    }

    /** direction: +1 применить, −1 откатить. */
    private function apply(User $user, NewsArticle $article, string $reaction, int $direction): void
    {
        $cfg = config('ranking.adaptation');
        $sign = $reaction === NewsFeedback::INTERESTING ? 1 : -1;
        $delta = $sign * $direction * $cfg['step'];

        // Темы статьи — те интересы пользователя, чьи слова в ней нашлись.
        foreach ($this->topicsOf($user, $article) as $slug) {
            $this->bump($user, AdaptationWeight::KIND_TOPIC, $slug, $delta, $cfg['cap']);
        }

        $this->bump($user, AdaptationWeight::KIND_SOURCE, mb_strtolower($article->source), $delta, $cfg['cap']);

        foreach ($this->keywordsOf($article, $cfg['max_keywords']) as $kw) {
            $this->bump($user, AdaptationWeight::KIND_KEYWORD, $kw, $delta, $cfg['cap']);
        }
    }

    private function bump(User $user, string $kind, string $key, float $delta, float $cap): void
    {
        $row = AdaptationWeight::firstOrNew(['user_id' => $user->id, 'kind' => $kind, 'key' => mb_substr($key, 0, 191)]);
        $row->weight = max(-$cap, min($cap, (float) $row->weight + $delta));

        // Почти нулевые веса не храним — таблица не растёт зря.
        if (abs($row->weight) < 0.01) {
            if ($row->exists) {
                $row->delete();
            }

            return;
        }

        $row->save();
        $row->touch(); // обновляем updated_at для затухания
    }

    /** @return array<int,string> */
    private function topicsOf(User $user, NewsArticle $article): array
    {
        $text = mb_strtolower($article->title.' '.$article->summary);
        $slugs = [];

        foreach ($user->ensureProfile()->interests()->get() as $interest) {
            foreach ((array) $interest->keywords as $kw) {
                if ($kw !== '' && str_contains($text, mb_strtolower($kw))) {
                    $slugs[] = $interest->slug;
                    break;
                }
            }
        }

        return $slugs;
    }

    /** Самые «весомые» (длинные, не служебные) слова заголовка. */
    private function keywordsOf(NewsArticle $article, int $limit): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($article->title), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $words = array_filter($words, fn ($w) => mb_strlen($w) >= 5 && ! in_array($w, self::STOP, true) && ! ctype_digit($w));
        $words = array_unique($words);

        usort($words, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));

        return array_slice($words, 0, $limit);
    }

    /**
     * Полный сброс адаптации: веса и история реакций (по вашему решению — «сбрасывать всё»).
     *
     * @return array{weights:int, feedback:int}
     */
    public function reset(User $user): array
    {
        return DB::transaction(function () use ($user) {
            return [
                'weights' => AdaptationWeight::where('user_id', $user->id)->delete(),
                'feedback' => NewsFeedback::where('user_id', $user->id)->delete(),
            ];
        });
    }

    /** Сколько данных накоплено — для панели «Моя адаптация». */
    public function summary(User $user): array
    {
        $weights = AdaptationWeight::where('user_id', $user->id)->get();
        $titles = Interest::pluck('title', 'slug');

        $strong = fn ($kind) => $weights->where('kind', $kind)
            ->filter(fn ($w) => abs($w->weight) >= 0.05)
            ->sortByDesc(fn ($w) => abs($w->weight))
            ->take(6)
            ->map(fn ($w) => [
                'key' => $kind === AdaptationWeight::KIND_TOPIC ? ($titles[$w->key] ?? $w->key) : $w->key,
                'weight' => round((float) $w->weight, 2),
            ])->values()->all();

        return [
            'likes' => NewsFeedback::where('user_id', $user->id)->where('reaction', NewsFeedback::INTERESTING)->count(),
            'dislikes' => NewsFeedback::where('user_id', $user->id)->where('reaction', NewsFeedback::NOT_INTERESTING)->count(),
            'topics' => $strong(AdaptationWeight::KIND_TOPIC),
            'sources' => $strong(AdaptationWeight::KIND_SOURCE),
            'keywords' => $strong(AdaptationWeight::KIND_KEYWORD),
            'has_data' => $weights->isNotEmpty() || NewsFeedback::where('user_id', $user->id)->exists(),
        ];
    }
}
