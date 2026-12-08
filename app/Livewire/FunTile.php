<?php

namespace App\Livewire;

use App\Models\AiText;
use App\Services\Fun\AiTextService;
use App\Services\Fun\EntertainmentService;
use App\Services\UserClock;
use App\Support\RuDate;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Reactive;
use Livewire\Component;
use RuntimeException;

/**
 * Плитка «Развлечения»: гороскоп и «установка дня» (ИИ + офлайн-версия),
 * карта Таро и кубик. Всё помечено как развлекательный контент.
 */
class FunTile extends Component
{
    /** Выбранный день (ГГГГ-ММ-ДД), реактивно приходит из Dashboard. */
    #[Reactive]
    public string $date;

    /** Вкладка: horoscope | tarot | dice */
    public string $tab = 'horoscope';

    /** Значение последнего броска — для анимации. */
    #[Locked]
    public ?int $lastRoll = null;

    /** Карта только что вытянута (для анимации переворота). */
    #[Locked]
    public bool $justDrawn = false;

    public ?string $error = null;

    private function day()
    {
        return app(UserClock::class)->parse($this->date);
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['horoscope', 'tarot', 'dice'], true)) {
            $this->tab = $tab;
            $this->error = null;
            $this->justDrawn = false;
            $this->lastRoll = null;
        }
    }

    // ---------- Таро ----------

    public function drawCard(EntertainmentService $fun): void
    {
        $this->error = null;

        try {
            $result = $fun->drawTarot(auth()->user(), $this->day());
            $this->justDrawn = $result['created'];
        } catch (InvalidArgumentException|RuntimeException $e) {
            $this->error = $e->getMessage();
        }
    }

    // ---------- Кубик ----------

    public function roll(EntertainmentService $fun): void
    {
        $this->error = null;

        try {
            $this->lastRoll = $fun->rollDice(auth()->user(), $this->day());
        } catch (InvalidArgumentException|RuntimeException $e) {
            $this->error = $e->getMessage();
        }
    }

    // ---------- Тексты ИИ ----------

    public function retry(string $kind, AiTextService $ai): void
    {
        $this->error = null;

        if (! in_array($kind, [AiText::KIND_HOROSCOPE, AiText::KIND_SETTING], true)) {
            return;
        }

        $user = auth()->user();
        $sign = $user->ensureProfile()->zodiac();

        // Повтор с ИИ имеет смысл только для сегодняшнего дня.
        if (! $sign || app(EntertainmentService::class)->dayKind($user, $this->day()) !== 'today') {
            return;
        }

        try {
            $ai->retry($kind, $sign, $this->day(), $user->id);
            $this->dispatch('notify', message: 'Пробуем ещё раз…');
        } catch (RuntimeException $e) {
            $this->error = $e->getMessage();
        }
    }

    /** Нужно ли опрашивать сервер: пока хотя бы один текст ещё генерируется. */
    private function anyPending(?AiText $h, ?AiText $s): bool
    {
        return ($h && $h->status === AiText::PENDING) || ($s && $s->status === AiText::PENDING);
    }

    public function render(UserClock $clock, EntertainmentService $fun, AiTextService $ai): View
    {
        $user = auth()->user();
        $profile = $user->ensureProfile();
        $day = $this->day();
        $kind = $fun->dayKind($user, $day);
        $sign = $profile->zodiac();

        $horoscope = $setting = null;

        // Тексты запрашиваем только для вкладки «Гороскоп» — не тратим токены зря.
        // ИИ вызываем ТОЛЬКО для сегодняшнего дня: иначе листание календаря
        // по месяцам запускало бы платные генерации на каждый день. Для прошлых и
        // будущих дней — офлайн-версия (бесплатно, всегда одинаковая).
        if ($this->tab === 'horoscope' && $sign) {
            $allowAi = $kind === 'today';
            $horoscope = $ai->get(AiText::KIND_HOROSCOPE, $sign, $day, $user->id, $allowAi);
            $setting = $ai->get(AiText::KIND_SETTING, $sign, $day, $user->id, $allowAi);
        }

        return view('livewire.fun-tile', [
            'sign' => $sign,
            'kind' => $kind,
            'dayTitle' => RuDate::dayMonth($day),
            'horoscope' => $horoscope,
            'setting' => $setting,
            'polling' => $this->anyPending($horoscope, $setting),
            'card' => $this->tab === 'tarot' ? $fun->tarotFor($user, $day) : null,
            'diceHistory' => $this->tab === 'dice' ? $fun->diceHistory($user, $day) : [],
            'diceCount' => $this->tab === 'dice' ? $fun->diceCount($user, $day) : 0,
        ]);
    }
}
