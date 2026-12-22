<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /** Kafedra ranglari (rasm bo'lmasa fon). */
    private const COLORS = [
        '#2563eb', '#059669', '#d97706', '#7c3aed', '#db2777', '#0891b2', '#65a30d',
        '#dc2626', '#4f46e5', '#0d9488', '#ca8a04', '#9333ea', '#ea580c', '#475569',
    ];

    /** [nom, professor, dotsent, katta o'qituvchi, assistent] */
    private const DEPARTMENTS = [
        ['Tabiiy tolalar texnologiyasi va injiniring', 7, 9.5, 7.25, 4],
        ['Buxgalteriya hisobi va marketing', 4, 11.5, 8.25, 9.25],
        ['Iqtisodiyot va menejment', 6, 8.5, 11.5, 10],
        ['Moda va dizayn', 6, 10.5, 6, 7.5],
        ['Yashil transformatsiya va sanoat xavfsizligi', 3.25, 7.75, 6, 5.25],
        ['Tikuv buyumlar texnologiyasi va raqamli injiniring', 1.75, 5, 4.75, 2],
        ['Charm va poyabzal muhandisligi', 4, 6.5, 4, 3.75],
        ['Avtomatlashtirish va dasturiy injiniring', 1.75, 6.5, 6.25, 4],
        ['Ipak, yigirish texnologiyalari va materialshunoslik', 7.5, 10.75, 7.5, 4.75],
        ['Kimyo va matbaa muhandisligi', 2.5, 5.75, 5.5, 2.25],
        ['To\'qimachilik matolari texnologiyasi', 4.75, 6.5, 4.75, 3],
        ['Aniq va tabiiy fanlar', 3.75, 6.5, 6.5, 5.5],
        ['O\'zbek va xorijiy tillar', 0, 6, 9, 7],
        ['Ijtimoiy fanlar va jismoniy madaniyat', 3, 6.5, 7.25, 4.25],
    ];

    public function run(): void
    {
        // 14 ta kafedra (rasmdagi jadval). Yangi bazada yaratiladi; avvalgi seeddan qolgan
        // "N-kafedra" nomli nol kvotali qator yangilanadi. Admin o'zgartirgan qiymatlarga tegilmaydi.
        foreach (self::DEPARTMENTS as $i => [$name, $prof, $dots, $katta, $ass]) {
            $n = $i + 1;
            $values = [
                'name' => $name, 'color' => self::COLORS[$i],
                'quota_professor' => $prof, 'quota_dotsent' => $dots, 'quota_katta' => $katta, 'quota_assistent' => $ass,
            ];
            $d = Department::firstOrCreate(['number' => $n], $values);
            $untouched = $d->name === $n.'-kafedra'
                && (float) $d->quota_professor + (float) $d->quota_dotsent + (float) $d->quota_katta + (float) $d->quota_assistent === 0.0;
            if (! $d->wasRecentlyCreated && $untouched) {
                $d->update($values);
            }
        }

        $admin = env('ADMIN_PASSWORD', 'Admin2026!');
        $demo = env('DEMO_PASSWORD', 'Kafedra2026!');

        $users = [
            ['admin@kafedraxodimlari.uz', 'Administrator', $admin, 'admin', null],
            ['moderator@kafedraxodimlari.uz', 'Moderator', $demo, 'moderator', null],
            ['kuzatuvchi@kafedraxodimlari.uz', 'Kuzatuvchi', $demo, 'kuzatuvchi', null],
            ['kafedra8@kafedraxodimlari.uz', '8-kafedra mudiri', $demo, 'mudir', 8],
        ];

        foreach ($users as [$email, $name, $pass, $role, $deptNo]) {
            User::firstOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make($pass),
                'role' => $role,
                'department_id' => $deptNo ? Department::where('number', $deptNo)->value('id') : null,
            ]);
        }
        // Parol esdan chiqsa: Render'da ADMIN_FORCE_PASSWORD o'rnatilsa, admin paroli shunga almashadi (kirgach o'zgaruvchini o'chiring).
        if (($force = env('ADMIN_FORCE_PASSWORD')) && strlen($force) >= 10) {
            User::where('email', 'admin@kafedraxodimlari.uz')->update(['password' => Hash::make($force)]);
            \Illuminate\Support\Facades\Cache::flush();
        }
        if (env('SEED_DEMO', true)) {
            $this->call(DemoSeeder::class);
        }
    }
}
