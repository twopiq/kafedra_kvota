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

    public function run(): void
    {
        // 14 ta kafedra. Nomlar va kvotalar admin tomonidan Statistika sahifasida kiritiladi;
        // mavjud qiymatlar qayta yozilmaydi (firstOrCreate).
        for ($i = 1; $i <= 14; $i++) {
            Department::firstOrCreate(
                ['number' => $i],
                ['name' => $i.'-kafedra', 'color' => self::COLORS[$i - 1]]
            );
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
    }
}
