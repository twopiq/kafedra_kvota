<?php

namespace App\Support;

/**
 * Oliy ta'lim professor-o'qituvchilarining bazaviy lavozim maoshlari (2026-yil 1-sentabrdan, so'm).
 * Qiymat: lavozim => [daraja kaliti => maosh]. Tartib jadvaldagidek (yuqoridan pastga).
 */
class Pay
{
    public const TIERS = [
        'mudir' => ['dsc' => 15136736, 'phd' => 14200445, 'none' => 12522918],
        'professor' => ['dsc' => 14434516, 'phd' => 13576248, 'dsc_only' => 12952053],
        'dotsent' => ['dsc' => 12210822, 'phd' => 11430579, 'none' => 10221197],
        'katta_oqituvchi' => ['both' => 10650334, 'one' => 10026140, 'none' => 9167869],
        'assistent' => ['both' => 9401944, 'one' => 8777746, 'none' => 8153552],
        'stajyor' => ['none' => 7217258],
    ];

    public static function tiers(string $position): array
    {
        return self::TIERS[$position] ?? [];
    }

    public static function hasTiers(string $position): bool
    {
        return isset(self::TIERS[$position]);
    }

    /** Standart (eng quyi) daraja kaliti. */
    public static function defaultTier(string $position): ?string
    {
        $t = self::tiers($position);

        return $t ? (array_key_exists('none', $t) ? 'none' : array_key_last($t)) : null;
    }

    public static function base(string $position, ?string $tier): ?int
    {
        return self::TIERS[$position][$tier] ?? null;
    }

    public static function salary(string $position, ?string $tier, float $rate): ?int
    {
        $b = self::base($position, $tier);

        return $b === null ? null : (int) round($b * $rate);
    }

    /** Eski/Excel matnini (DSc, PhD, to'liq matn) daraja kalitiga aylantiradi. */
    public static function normalize(string $position, ?string $raw): ?string
    {
        $tiers = self::tiers($position);
        if (! $tiers) {
            return null;
        }
        $raw = trim((string) $raw);
        if (isset($tiers[$raw])) {
            return $raw;
        }
        foreach (array_keys($tiers) as $k) {
            foreach (['uz', 'ru', 'en'] as $loc) {
                if (mb_strtolower($raw) === mb_strtolower(trans('app.pay.'.$k.'_s', [], $loc))) {
                    return $k;
                }
            }
        }
        $l = mb_strtolower($raw);
        $guess = match (true) {
            str_contains($l, 'dsc'), str_contains($l, 'doktor'), str_contains($l, 'professor') => 'dsc',
            str_contains($l, 'phd'), str_contains($l, 'nomzod'), str_contains($l, 'dotsent') => 'phd',
            default => null,
        };
        if (in_array($position, ['katta_oqituvchi', 'assistent'], true)) {
            $guess = $guess ? 'one' : null;
        }

        return ($guess && isset($tiers[$guess])) ? $guess : self::defaultTier($position);
    }

    public static function short(?string $tier): string
    {
        return $tier ? (trans()->has('app.pay.'.$tier.'_s') ? __('app.pay.'.$tier.'_s') : $tier) : '—';
    }

    public static function money(?int $v): string
    {
        return $v === null ? '—' : number_format($v, 0, '', ' ');
    }

    /** Forma uchun: lavozim => [[key, to'liq matn, qisqa, maosh], ...] */
    public static function forJs(): array
    {
        $out = [];
        foreach (self::TIERS as $pos => $tiers) {
            foreach ($tiers as $k => $amount) {
                $out[$pos][] = ['key' => $k, 'label' => __('app.pay.'.$k), 'short' => __('app.pay.'.$k.'_s'), 'amount' => $amount];
            }
        }

        return $out;
    }
}
