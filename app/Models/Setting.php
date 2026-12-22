<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public $timestamps = false;
    public $incrementing = false;
    protected $primaryKey = 'key';
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'site_name' => 'Kafedra xodimlari',
        'academic_year' => '2026-2027',
        'include_hourly' => '0',
        'warn_overflow' => '1',
        'login_lockout' => '1',
        'backup_retention_days' => '30',
        'demo_seeded' => '0',
    ];

    private static ?array $cache = null;

    public static function all_(): array
    {
        if (self::$cache === null) {
            try {
                self::$cache = static::query()->pluck('value', 'key')->all();
            } catch (\Throwable $e) {
                self::$cache = []; // jadval hali yaratilmagan (migratsiya paytida)
            }
        }

        return self::$cache;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        return self::all_()[$key] ?? self::DEFAULTS[$key] ?? $default;
    }

    public static function bool(string $key): bool
    {
        return self::get($key) === '1';
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        self::$cache = null;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
