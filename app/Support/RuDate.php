<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Русское форматирование дат без зависимости от локали сервера
 * (на shared-хостинге setlocale / intl часто недоступны).
 */
class RuDate
{
    private const MONTHS_NOM = [1 => 'Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь', 'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь'];
    private const MONTHS_GEN = [1 => 'января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
    private const WEEKDAYS = [1 => 'понедельник', 'вторник', 'среда', 'четверг', 'пятница', 'суббота', 'воскресенье'];

    /** «Март 2026» */
    public static function monthYear(CarbonInterface $d): string
    {
        return self::MONTHS_NOM[$d->month].' '.$d->year;
    }

    /** «5 марта» */
    public static function dayMonth(CarbonInterface $d): string
    {
        return $d->day.' '.self::MONTHS_GEN[$d->month];
    }

    /** «5 марта 2026» */
    public static function full(CarbonInterface $d): string
    {
        return self::dayMonth($d).' '.$d->year;
    }

    /** «четверг, 5 марта 2026» */
    public static function fullWithWeekday(CarbonInterface $d): string
    {
        return self::WEEKDAYS[$d->dayOfWeekIso].', '.self::full($d);
    }
}
