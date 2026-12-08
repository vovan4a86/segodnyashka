<?php

namespace App\Enums;

use Carbon\CarbonInterface;

enum ZodiacSign: string
{
    case Aries = 'aries';
    case Taurus = 'taurus';
    case Gemini = 'gemini';
    case Cancer = 'cancer';
    case Leo = 'leo';
    case Virgo = 'virgo';
    case Libra = 'libra';
    case Scorpio = 'scorpio';
    case Sagittarius = 'sagittarius';
    case Capricorn = 'capricorn';
    case Aquarius = 'aquarius';
    case Pisces = 'pisces';

    public function title(): string
    {
        return match ($this) {
            self::Aries => 'Овен',
            self::Taurus => 'Телец',
            self::Gemini => 'Близнецы',
            self::Cancer => 'Рак',
            self::Leo => 'Лев',
            self::Virgo => 'Дева',
            self::Libra => 'Весы',
            self::Scorpio => 'Скорпион',
            self::Sagittarius => 'Стрелец',
            self::Capricorn => 'Козерог',
            self::Aquarius => 'Водолей',
            self::Pisces => 'Рыбы',
        };
    }

    public function symbol(): string
    {
        return match ($this) {
            self::Aries => '♈',
            self::Taurus => '♉',
            self::Gemini => '♊',
            self::Cancer => '♋',
            self::Leo => '♌',
            self::Virgo => '♍',
            self::Libra => '♎',
            self::Scorpio => '♏',
            self::Sagittarius => '♐',
            self::Capricorn => '♑',
            self::Aquarius => '♒',
            self::Pisces => '♓',
        };
    }

    public function element(): string
    {
        return match ($this) {
            self::Aries, self::Leo, self::Sagittarius => 'Огонь',
            self::Taurus, self::Virgo, self::Capricorn => 'Земля',
            self::Gemini, self::Libra, self::Aquarius => 'Воздух',
            self::Cancer, self::Scorpio, self::Pisces => 'Вода',
        };
    }

    /** Период действия знака, для подсказки в интерфейсе. */
    public function period(): string
    {
        return match ($this) {
            self::Aries => '21 марта — 19 апреля',
            self::Taurus => '20 апреля — 20 мая',
            self::Gemini => '21 мая — 20 июня',
            self::Cancer => '21 июня — 22 июля',
            self::Leo => '23 июля — 22 августа',
            self::Virgo => '23 августа — 22 сентября',
            self::Libra => '23 сентября — 22 октября',
            self::Scorpio => '23 октября — 21 ноября',
            self::Sagittarius => '22 ноября — 21 декабря',
            self::Capricorn => '22 декабря — 19 января',
            self::Aquarius => '20 января — 18 февраля',
            self::Pisces => '19 февраля — 20 марта',
        };
    }

    public static function fromDate(CarbonInterface $date): self
    {
        $md = $date->month * 100 + $date->day;

        return match (true) {
            $md >= 321 && $md <= 419 => self::Aries,
            $md >= 420 && $md <= 520 => self::Taurus,
            $md >= 521 && $md <= 620 => self::Gemini,
            $md >= 621 && $md <= 722 => self::Cancer,
            $md >= 723 && $md <= 822 => self::Leo,
            $md >= 823 && $md <= 922 => self::Virgo,
            $md >= 923 && $md <= 1022 => self::Libra,
            $md >= 1023 && $md <= 1121 => self::Scorpio,
            $md >= 1122 && $md <= 1221 => self::Sagittarius,
            $md >= 1222 || $md <= 119 => self::Capricorn,
            $md >= 120 && $md <= 218 => self::Aquarius,
            default => self::Pisces, // 19 февраля — 20 марта
        };
    }
}
