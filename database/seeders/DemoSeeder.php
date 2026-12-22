<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Namuna xodimlar (dizayndagi bandlik raqamlariga mos). Faqat bir marta va faqat xodimlar jadvali
 * bo'sh bo'lsa qo'shiladi; Sozlamalar sahifasidagi tugma bilan o'chiriladi (notes = [namuna]).
 */
class DemoSeeder extends Seeder
{
    /** Kafedra raqami => band shtat (jami) */
    private const BAND = [1 => 25.25, 2 => 33, 3 => 32, 4 => 28.5, 5 => 22.25, 6 => 13, 7 => 19.25, 8 => 16.75, 9 => 27.5, 10 => 16, 11 => 18, 12 => 20.25, 13 => 22, 14 => 20.25];

    private const POSITIONS = ['professor' => 'quota_professor', 'dotsent' => 'quota_dotsent', 'katta_oqituvchi' => 'quota_katta', 'assistent' => 'quota_assistent'];

    public function run(): void
    {
        if (Setting::bool('demo_seeded') || Employee::withTrashed()->exists()) {
            return;
        }

        foreach (Department::orderBy('number')->get() as $d) {
            $band = self::BAND[$d->number] ?? null;
            if ($band === null) {
                continue;
            }
            $occupied = [];
            foreach (self::POSITIONS as $pos => $col) {
                $occupied[$pos] = (float) $d->{$col};
            }
            $diff = round(array_sum($occupied) - $band, 2);

            if ($diff < 0) {                       // kvotadan oshgan kafedra
                $occupied['professor'] += -$diff;
            }
            for ($left = $diff; $left > 0.001;) {   // vakansiyani lavozimlarga 0,25 dan teng taqsimlash
                foreach ($occupied as $pos => $x) {
                    if ($left > 0.001 && $x >= 0.25) {
                        $occupied[$pos] -= 0.25;
                        $left -= 0.25;
                    }
                }
            }

            $n = 0;
            $make = function (string $pos, string $emp, float $rate, ?string $degree) use ($d, &$n) {
                $n++;
                Employee::create([
                    'department_id' => $d->id, 'full_name' => sprintf('Xodim %02d F.I.Sh.', $n), 'position' => $pos, 'employment' => $emp,
                    'rate' => $rate, 'degree' => $degree, 'salary' => \App\Support\Pay::salary($pos, $degree, $rate), 'notes' => '[namuna]', 'is_active' => true, 'is_public' => true,
                ]);
            };
            $make('mudir', 'asosiy', 1, 'phd');
            foreach ($occupied as $pos => $x) {
                $degree = ['professor' => 'dsc', 'dotsent' => 'phd', 'katta_oqituvchi' => 'one', 'assistent' => 'none'][$pos];
                for ($i = 0; $i < (int) floor($x + 1e-9); $i++) {
                    $make($pos, 'asosiy', 1, $degree);
                }
                $rest = round($x - floor($x + 1e-9), 2);
                if ($rest > 0.001) {
                    $make($pos, 'orindosh', $rest, $degree);
                }
            }
            $make('assistent', 'soatbay', 0.25, 'none'); // kvotaga sanalmaydi
        }
        Setting::put('demo_seeded', '1');
    }
}
