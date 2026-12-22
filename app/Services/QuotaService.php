<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Setting;
use Illuminate\Support\Collection;

class QuotaService
{
    /** lavozim => kvota ustuni */
    public const MAP = [
        'professor' => 'quota_professor',
        'dotsent' => 'quota_dotsent',
        'katta_oqituvchi' => 'quota_katta',
        'assistent' => 'quota_assistent',
    ];

    public const COUNTED_EMPLOYMENTS = ['asosiy', 'orindosh'];

    /** Kvotaga sanaladigan ish turlari (sozlamada soatbay ham yoqilishi mumkin). */
    public static function counted(): array
    {
        return Setting::bool('include_hourly') ? [...self::COUNTED_EMPLOYMENTS, 'soatbay'] : self::COUNTED_EMPLOYMENTS;
    }

    public function status(float $quota, float $occupied): string
    {
        $q = round($quota, 2);
        $o = round($occupied, 2);

        return $o > $q ? 'over' : ($o < $q ? 'under' : 'full');
    }

    /** @return Collection<int, array> har bir kafedra uchun kvota qatori */
    public function rows(): Collection
    {
        $sums = Employee::query()
            ->whereIn('position', array_keys(self::MAP))
            ->whereIn('employment', self::counted())
            ->where('is_active', true)
            ->selectRaw('department_id, position, SUM(rate) as total')
            ->groupBy('department_id', 'position')
            ->get()
            ->groupBy('department_id');

        return Department::orderBy('number')->get()->map(function (Department $d) use ($sums) {
            $own = ($sums[$d->id] ?? collect())->pluck('total', 'position');
            $positions = [];
            $quotaTotal = 0.0;
            $occTotal = 0.0;
            $anyOver = false;
            $anyUnder = false;

            foreach (self::MAP as $pos => $col) {
                $quota = (float) $d->{$col};
                $occ = (float) ($own[$pos] ?? 0);
                $st = $this->status($quota, $occ);
                $anyOver |= $st === 'over';
                $anyUnder |= $st === 'under';
                $positions[$pos] = ['quota' => $quota, 'occupied' => $occ, 'diff' => round($quota - $occ, 2), 'status' => $st];
                $quotaTotal += $quota;
                $occTotal += $occ;
            }

            return [
                'department' => $d,
                'positions' => $positions,
                'quota' => $quotaTotal,
                'occupied' => $occTotal,
                'diff' => round($quotaTotal - $occTotal, 2),
                'status' => $anyOver ? 'over' : ($anyUnder ? 'under' : 'full'),
            ];
        });
    }

    /** Xodim kvotaga sanaladimi va qancha. */
    public function contribution(string $position, string $employment, float $rate, bool $active): float
    {
        return ($active && isset(self::MAP[$position]) && in_array($employment, self::counted(), true)) ? $rate : 0.0;
    }

    /** O'zgarishdan keyin lavozim kvotasi oshsa: [kvota, keyin] aks holda null. */
    public function overflow(Department $d, array $new, ?Employee $existing = null): ?array
    {
        $col = self::MAP[$new['position']] ?? null;
        $add = $this->contribution($new['position'], $new['employment'], (float) $new['rate'], (bool) ($new['is_active'] ?? true));
        $old = $existing ? $this->contribution($existing->position, $existing->employment, (float) $existing->rate, (bool) $existing->is_active) : 0.0;
        if (! $col || $add <= $old) {
            return null;
        }
        $occ = (float) Employee::where('department_id', $d->id)
            ->where('position', $new['position'])->where('is_active', true)
            ->whereIn('employment', self::counted())
            ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
            ->sum('rate');
        $after = round($occ + $add, 2);

        return $after > round((float) $d->{$col}, 2) ? ['quota' => (float) $d->{$col}, 'after' => $after] : null;
    }

    public function forDepartment(Department $d): array
    {
        return $this->rows()->firstWhere(fn ($r) => $r['department']->id === $d->id);
    }

    public function totals(Collection $rows): array
    {
        $t = ['quota' => 0.0, 'occupied' => 0.0, 'positions' => []];
        foreach (array_keys(self::MAP) as $pos) {
            $t['positions'][$pos] = [
                'quota' => $rows->sum(fn ($r) => $r['positions'][$pos]['quota']),
                'occupied' => $rows->sum(fn ($r) => $r['positions'][$pos]['occupied']),
            ];
        }
        $t['quota'] = $rows->sum('quota');
        $t['occupied'] = $rows->sum('occupied');
        $t['diff'] = round($t['quota'] - $t['occupied'], 2);

        return $t;
    }
}
