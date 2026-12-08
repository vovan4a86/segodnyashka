<?php

namespace App\Livewire;

use App\Jobs\RefreshNewsJob;
use App\Models\NewsFeedback;
use App\Services\News\AdaptationService;
use App\Services\News\NewsRanker;
use App\Services\News\NewsRepository;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Плитка новостей: реальные публикации из RSS российских СМИ,
 * подборка по интересам с объяснением причин, реакции и адаптация.
 */
class NewsTile extends Component
{
    /** Сколько карточек показано. Меняется только методом more(); подмена с клиента запрещена. */
    #[Locked]
    public int $limit = 0;

    /** true — учитывать реакции; false — только интересы (для сравнения). */
    public bool $useAdaptation = true;

    /** id статьи, у которой раскрыт разбор «почему здесь». */
    public ?int $explainId = null;

    public bool $showAdaptPanel = false;
    public bool $confirmReset = false;

    /** Сводка изменения интересов и состояние порядка до неё. */
    #[Locked]
    public ?array $interestsChange = null;

    /** Фоновое обновление запрошено — показываем индикатор. */
    #[Locked]
    public bool $refreshing = false;

    /** Последняя скрытая вами новость — чтобы можно было сразу отменить («Вернуть»). */
    #[Locked]
    public ?array $lastHidden = null;

    public function mount(): void
    {
        $this->limit = (int) config('ranking.page_size', 8);
        $this->useAdaptation = (bool) auth()->user()->ensureProfile()->adaptation_enabled;

        $this->requestRefreshIfStale();
    }

    // ---------- обновление данных ----------

    private function requestRefreshIfStale(): void
    {
        $repo = app(NewsRepository::class);

        if (! $repo->isStale()) {
            return;
        }

        $this->dispatchRefresh();
    }

    /**
     * Ставит обновление в очередь. Если очередь синхронная (sync) — запрос пользователя
     * заблокировался бы на время загрузки RSS, поэтому в этом случае запускаем после
     * ответа (dispatchAfterResponse), а страница сначала показывает то, что уже есть.
     */
    private function dispatchRefresh(): void
    {
        if (config('queue.default') === 'sync') {
            RefreshNewsJob::dispatchAfterResponse();
        } else {
            RefreshNewsJob::dispatch();
        }

        $this->refreshing = true;
    }

    /** Кнопка «Обновить». Не чаще раза в 60 секунд на пользователя. */
    public function refresh(): void
    {
        $key = 'news-refresh:'.auth()->id();

        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($key, 1)) {
            $this->dispatch('notify', message: 'Обновлять можно не чаще раза в минуту');

            return;
        }

        \Illuminate\Support\Facades\RateLimiter::hit($key, 60);

        $this->dispatchRefresh();
        $this->dispatch('notify', message: 'Обновление запущено');
    }

    /** Периодический опрос: пока идёт обновление, проверяем, не пришёл ли результат. */
    public function poll(): void
    {
        $status = app(NewsRepository::class)->status();

        if ($status && ! app(NewsRepository::class)->isStale()) {
            $this->refreshing = false;
        }

        unset($this->ranked, $this->status);
    }

    // ---------- реакции ----------

    public function react(int $articleId, string $reaction, AdaptationService $adaptation): void
    {
        try {
            $result = $adaptation->react(auth()->user(), $articleId, $reaction);
        } catch (\Throwable) {
            $this->dispatch('notify', message: 'Не удалось сохранить реакцию. Попробуйте ещё раз.');

            return;
        }

        unset($this->ranked, $this->adaptSummary);

        if ($result === NewsFeedback::NOT_INTERESTING) {
            $article = \App\Models\NewsArticle::find($articleId);
            $this->lastHidden = $article ? ['id' => $article->id, 'title' => \Illuminate\Support\Str::limit($article->title, 70)] : null;
        } elseif ($result === NewsFeedback::INTERESTING) {
            $this->lastHidden = null;
            $this->dispatch('notify', message: 'Учтём: больше подобного.');
        }
    }

    /** Отмена только что сделанного скрытия. Работает только для самой последней скрытой новости. */
    public function undoHide(AdaptationService $adaptation): void
    {
        if (! $this->lastHidden) {
            return;
        }

        $adaptation->react(auth()->user(), (int) $this->lastHidden['id'], NewsFeedback::NOT_INTERESTING);
        $this->lastHidden = null;
        unset($this->ranked, $this->adaptSummary);
    }

    public function dismissHidden(): void
    {
        $this->lastHidden = null;
    }

    // ---------- интерфейс ----------

    public function toggleExplain(int $articleId): void
    {
        $this->explainId = $this->explainId === $articleId ? null : $articleId;
    }

    public function toggleAdaptation(): void
    {
        $this->useAdaptation = ! $this->useAdaptation;
        auth()->user()->ensureProfile()->update(['adaptation_enabled' => $this->useAdaptation]);
        unset($this->ranked);
    }

    public function toggleAdaptPanel(): void
    {
        $this->showAdaptPanel = ! $this->showAdaptPanel;
        $this->confirmReset = false;
    }

    public function askReset(): void
    {
        $this->confirmReset = true;
    }

    public function cancelReset(): void
    {
        $this->confirmReset = false;
    }

    public function resetAdaptation(AdaptationService $adaptation): void
    {
        $r = $adaptation->reset(auth()->user());
        $this->confirmReset = false;

        unset($this->ranked, $this->adaptSummary);
        $this->dispatch('notify', message: 'Адаптация сброшена: удалено весов — '.$r['weights'].', реакций — '.$r['feedback']);
    }

    public function more(): void
    {
        // Потолок: даже честными кликами нет смысла рендерить сотни карточек.
        $this->limit = min($this->limit + (int) config('ranking.page_size', 8), 96);
    }

    public function dismissChange(): void
    {
        $this->interestsChange = null;
    }

    // ---------- события ----------

    /**
     * Пользователь изменил интересы: запоминаем прежний порядок,
     * пересчитываем и показываем, что поднялось/опустилось и почему.
     */
    #[On('interests-updated')]
    public function onInterestsUpdated(array $added = [], array $removed = []): void
    {
        // Входные данные приходят из события браузера и могут быть подделаны:
        // оставляем только короткие строки и ограничиваем количество.
        $clean = fn (array $a) => array_slice(array_map(
            fn ($v) => mb_substr((string) $v, 0, 64),
            array_filter($a, 'is_string'),
        ), 0, 15);
        $added = array_values($clean($added));
        $removed = array_values($clean($removed));

        $before = $this->ranked['items']->mapWithKeys(fn ($s) => [$s->article->id => $s->position])->all();

        unset($this->ranked);

        $after = $this->ranked['items'];

        $up = [];
        $down = [];
        $new = 0;

        foreach ($after->take(30) as $s) {
            $prev = $before[$s->article->id] ?? null;

            if ($prev === null) {
                $new++;

                continue;
            }

            if ($prev - $s->position >= 3) {
                $up[] = ['id' => $s->article->id, 'title' => $s->article->title, 'delta' => $prev - $s->position];
            } elseif ($s->position - $prev >= 3) {
                $down[] = ['id' => $s->article->id, 'title' => $s->article->title, 'delta' => $s->position - $prev];
            }
        }

        usort($up, fn ($a, $b) => $b['delta'] <=> $a['delta']);
        usort($down, fn ($a, $b) => $b['delta'] <=> $a['delta']);

        $this->interestsChange = [
            'added' => $added,
            'removed' => $removed,
            'up' => array_slice($up, 0, 3),
            'down' => array_slice($down, 0, 3),
            'new' => $new,
        ];
    }

    // ---------- данные ----------

    #[Computed]
    public function ranked(): array
    {
        return app(NewsRanker::class)->rank(auth()->user(), $this->useAdaptation);
    }

    #[Computed]
    public function status(): ?array
    {
        return app(NewsRepository::class)->status();
    }

    #[Computed]
    public function adaptSummary(): array
    {
        return app(AdaptationService::class)->summary(auth()->user());
    }

    #[Computed]
    public function hasInterests(): bool
    {
        return auth()->user()->ensureProfile()->interests()->exists();
    }

    public function render(): View
    {
        $ranked = $this->ranked;
        $status = $this->status;

        // Состояние источника для интерфейса.
        $state = match (true) {
            $status === null => 'never',                       // ни разу не загружали
            ! $status['ok'] => 'failed',                       // все источники недоступны
            ! empty($status['failures']) => 'partial',         // часть источников недоступна
            default => 'ok',
        };

        return view('livewire.news-tile', [
            'items' => $ranked['items']->take($this->limit),
            'total' => $ranked['items']->count(),
            'hidden' => $ranked['hidden'],
            'state' => $state,
            'lastOkAt' => ! empty($status['last_ok_at']) ? \Carbon\Carbon::parse($status['last_ok_at'])->setTimezone(auth()->user()->ensureProfile()->timezone) : null,
            'failures' => $status['failures'] ?? [],
            // Реакции одним запросом (а не по запросу на каждую карточку).
            'reactions' => NewsFeedback::where('user_id', auth()->id())->pluck('reaction', 'news_article_id')->all(),
            'tz' => auth()->user()->ensureProfile()->timezone,
        ]);
    }
}
