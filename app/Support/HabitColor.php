<?php

namespace App\Support;

/**
 * Tailwind генерирует только те классы, которые встречаются в исходниках
 * целиком. Поэтому цвета перечислены явными строками, а не собираются из
 * кусков вроде "bg-{$color}-500".
 */
class HabitColor
{
    private const BG = [
        'emerald' => 'bg-emerald-500',
        'sky' => 'bg-sky-500',
        'violet' => 'bg-violet-500',
        'amber' => 'bg-amber-500',
        'rose' => 'bg-rose-500',
        'teal' => 'bg-teal-500',
    ];

    public static function bg(?string $color): string
    {
        return self::BG[$color] ?? self::BG['emerald'];
    }
}
