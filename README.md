# Kafedra xodimlari (Laravel 12)

Kafedralar, xodimlar va shtat kvotasi nazorati. Rollar, Excel import/eksport, statistika, chop etish, qorong'i rejim, Uz/Ru/En.

## Ishga tushirish
```bash
composer install
cp .env.example .env        # DB_PASSWORD ni yozing (PostgreSQL)
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve           # http://127.0.0.1:8000
```
Namuna hisoblar (parollar `.env` dagi `ADMIN_PASSWORD`, `DEMO_PASSWORD`; faqat birinchi `--seed` da):
`admin@kafedraxodimlari.uz`, `moderator@…`, `kuzatuvchi@…`, `kafedra8@…` (8-kafedra mudiri).

## Muhim
14 ta kafedra `N-kafedra` nomi bilan va nol kvota bilan yaratiladi. Admin **Statistika** sahifasidagi ✎ tugmasi orqali nom va kvotani kiritadi (seeder qayta ishlaganda ular qayta yozilmaydi).
