<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Días hábiles en Colombia (Ley 51 de 1983), necesarios para los plazos de retracto y PQR.
 */
class ColombianCalendar
{
    /** @var array<int, list<string>> */
    private static array $holidays = [];

    public static function addBusinessDays(CarbonInterface $from, int $days): CarbonImmutable
    {
        $date = CarbonImmutable::instance($from)->startOfDay();

        while ($days > 0) {
            $date = $date->addDay();

            if (self::isBusinessDay($date)) {
                $days--;
            }
        }

        return $date;
    }

    public static function isBusinessDay(CarbonInterface $date): bool
    {
        return ! $date->isWeekend() && ! in_array($date->format('Y-m-d'), self::holidays($date->year), true);
    }

    /** @return list<string> */
    public static function holidays(int $year): array
    {
        return self::$holidays[$year] ??= self::calculate($year);
    }

    /** @return list<string> */
    private static function calculate(int $year): array
    {
        $fixed = ['01-01', '05-01', '07-20', '08-07', '12-08', '12-25'];
        $movedToMonday = ['01-06', '03-19', '06-29', '08-15', '10-12', '11-01', '11-11'];

        $holidays = array_map(fn (string $day): string => "{$year}-{$day}", $fixed);

        foreach ($movedToMonday as $day) {
            $date = CarbonImmutable::parse("{$year}-{$day}");
            $holidays[] = ($date->isMonday() ? $date : $date->next(CarbonInterface::MONDAY))->format('Y-m-d');
        }

        $easter = self::easterSunday($year);

        foreach ([-3, -2, 43, 64, 71] as $offset) {
            $holidays[] = $easter->addDays($offset)->format('Y-m-d');
        }

        return $holidays;
    }

    /** Algoritmo gregoriano anónimo: evita depender de la extensión calendar en el hosting. */
    private static function easterSunday(int $year): CarbonImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $g = intdiv(8 * $b + 13, 25);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 19 * $l, 433);
        $month = intdiv($h + $l - 7 * $m + 90, 25);
        $day = ($h + $l - 7 * $m + 33 * $month + 19) % 32;

        return CarbonImmutable::create($year, $month, $day);
    }
}
