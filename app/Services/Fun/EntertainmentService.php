<?php

namespace App\Services\Fun;

use App\Models\DailyEntertainment;
use App\Models\DiceRoll;
use App\Models\User;
use App\Services\UserClock;
use App\Support\TarotDeck;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;

/**
 * Таро и кубик.
 *
 * Правила (показываются пользователю в интерфейсе):
 *  • Таро — ОДНА карта на пользователя в день. Повторное «вытягивание» возвращает ту же карту.
 *    Тянуть можно только за сегодня. Прошлые дни — просмотр сохранённого; если карту в тот
 *    день не тянули — так и пишем, историю не придумываем. Будущие дни закрыты.
 *  • Кубик — d6, бросать можно сколько угодно, только за сегодня. Хранится последний бросок
 *    и история последних бросков дня.
 */
class EntertainmentService
{
    public const DICE_HISTORY = 6;

    public function __construct(private readonly UserClock $clock)
    {
    }

    // ---------- Таро ----------

    /** Сохранённая карта на день или null. */
    public function tarotFor(User $user, CarbonImmutable $date): ?array
    {
        $row = DailyEntertainment::where(['user_id' => $user->id, 'type' => DailyEntertainment::TAROT])
            ->whereDate('date', $date->toDateString())
            ->first();

        return $row ? $this->presentCard($row->payload) : null;
    }

    /**
     * Вытягивает карту. Идемпотентно: если на день уже есть карта — возвращает её.
     *
     * @return array{card: array, created: bool}
     */
    public function drawTarot(User $user, CarbonImmutable $date): array
    {
        $this->assertToday($user, $date, 'Карту можно вытянуть только на сегодня.');

        $existing = $this->tarotFor($user, $date);
        if ($existing) {
            return ['card' => $existing, 'created' => false];
        }

        try {
            $payload = [
                'card_id' => random_int(0, TarotDeck::COUNT - 1),
                'reversed' => random_int(0, 3) === 0, // ~25% перевёрнутых
            ];

            // firstOrCreate на пару (пользователь, день, тип): двойной клик или две вкладки
            // не создадут две карты.
            $row = DailyEntertainment::firstOrCreate(
                ['user_id' => $user->id, 'type' => DailyEntertainment::TAROT, 'date' => $date->toDateString()],
                ['payload' => $payload],
            );
        } catch (\Throwable $e) {
            throw new \RuntimeException('Не удалось вытянуть карту. Попробуйте ещё раз.', 0, $e);
        }

        return ['card' => $this->presentCard($row->payload), 'created' => $row->wasRecentlyCreated];
    }

    private function presentCard(array $payload): array
    {
        $card = TarotDeck::card((int) $payload['card_id']);
        $reversed = (bool) ($payload['reversed'] ?? false);

        return $card + [
            'reversed' => $reversed,
            'meaning' => $reversed ? $card['reversed'] : $card['upright'],
            'numeral' => TarotDeck::numeral($card['id']),
        ];
    }

    // ---------- Кубик ----------

    /** @return array<int, int>  значения за день, новые сверху */
    public function diceHistory(User $user, CarbonImmutable $date): array
    {
        return DiceRoll::where('user_id', $user->id)
            ->whereDate('date', $date->toDateString())
            ->orderByDesc('id')
            ->limit(self::DICE_HISTORY)
            ->pluck('value')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    public function diceCount(User $user, CarbonImmutable $date): int
    {
        return DiceRoll::where('user_id', $user->id)->whereDate('date', $date->toDateString())->count();
    }

    public function rollDice(User $user, CarbonImmutable $date): int
    {
        $this->assertToday($user, $date, 'Бросать кубик можно только сегодня.');

        // Защита от «накрутки» истории: не чаще 30 бросков в минуту.
        $key = 'dice:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 30)) {
            throw new InvalidArgumentException('Слишком часто. Подождите немного.');
        }
        RateLimiter::hit($key, 60);

        $value = random_int(1, 6);

        DiceRoll::create(['user_id' => $user->id, 'date' => $date->toDateString(), 'value' => $value]);

        return $value;
    }

    // ---------- общее ----------

    /** Статус дня для интерфейса: today | past | future. */
    public function dayKind(User $user, CarbonImmutable $date): string
    {
        $today = $this->clock->today($user);

        return match (true) {
            $date->isSameDay($today) => 'today',
            $date->lt($today) => 'past',
            default => 'future',
        };
    }

    private function assertToday(User $user, CarbonImmutable $date, string $message): void
    {
        if ($this->dayKind($user, $date) !== 'today') {
            throw new InvalidArgumentException($message);
        }
    }
}
