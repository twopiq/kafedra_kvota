<?php

namespace App\Support;

class Fmt
{
    /** 25.25 -> "25,25" (uz/ru) yoki "25.25" (en); ortiqcha nollar olib tashlanadi. */
    public static function n(float|int|string|null $v): string
    {
        $s = rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
        $s = ($s === '' || $s === '-0') ? '0' : $s;

        return app()->getLocale() === 'en' ? $s : str_replace('.', ',', $s);
    }

    public static function pct(float $part, float $whole): int
    {
        return $whole > 0 ? (int) min(100, round($part / $whole * 100)) : 0;
    }
}
