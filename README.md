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

## Kafedralar va kvota
14 ta kafedra nomi va kvotalari `DatabaseSeeder` da (rasmdagi jadval). `php artisan migrate --seed` ularni yaratadi; avval "N-kafedra" nomi va nol kvota bilan yaratilgan qatorlar yangilanadi, admin o'zgartirgan qiymatlarga tegilmaydi.
13-kafedra: jadvalda jami 21,00, lavozimlar yig'indisi 22,00. Qiymatlar jadvaldagidek kiritilgan.

## Testlar
```bash
php artisan test
```
