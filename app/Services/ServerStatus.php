<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Backup;
use App\Models\DepartmentImage;
use Illuminate\Support\Facades\DB;

class ServerStatus
{
    public function db(): array
    {
        $t = microtime(true);
        try {
            DB::select('select 1');
            $ok = true;
        } catch (\Throwable $e) {
            $ok = false;
        }

        return ['ok' => $ok, 'ms' => (int) round((microtime(true) - $t) * 1000), 'driver' => DB::getDriverName()];
    }

    public function cpu(): ?int
    {
        $load = function_exists('sys_getloadavg') ? sys_getloadavg() : false;
        if (! $load) {
            return null;
        }
        $cores = max(1, (int) @shell_exec('nproc 2>/dev/null') ?: 1);

        return (int) min(100, round($load[0] / $cores * 100));
    }

    /** @return array{used:int,total:int}|null MB */
    public function ram(): ?array
    {
        $cur = @file_get_contents('/sys/fs/cgroup/memory.current');
        $max = @file_get_contents('/sys/fs/cgroup/memory.max');
        if ($cur !== false && $max !== false && is_numeric(trim($max))) {
            return ['used' => (int) round(trim($cur) / 1048576), 'total' => (int) round(trim($max) / 1048576)];
        }
        $mi = @file_get_contents('/proc/meminfo');
        if ($mi && preg_match('/MemTotal:\s+(\d+)/', $mi, $t) && preg_match('/MemAvailable:\s+(\d+)/', $mi, $a)) {
            return ['used' => (int) round(($t[1] - $a[1]) / 1024), 'total' => (int) round($t[1] / 1024)];
        }

        return null;
    }

    public function disk(): ?array
    {
        $total = @disk_total_space(base_path());
        $free = @disk_free_space(base_path());

        return $total ? ['used_pct' => (int) round(($total - $free) / $total * 100), 'free_gb' => round($free / 1073741824, 1)] : null;
    }

    /** Baza hajmi MB va bepul reja chegarasi (Supabase: 500 MB). */
    public function dbSize(): array
    {
        try {
            $bytes = match (DB::getDriverName()) {
                'pgsql' => (int) DB::selectOne('select pg_database_size(current_database()) as s')->s,
                'sqlite' => (int) @filesize(DB::connection()->getDatabaseName()),
                default => 0,
            };
        } catch (\Throwable $e) {
            $bytes = 0;
        }
        $limit = 500;

        return ['mb' => round($bytes / 1048576, 1), 'limit' => $limit, 'pct' => $bytes ? (int) min(100, round($bytes / 1048576 / $limit * 100)) : 0];
    }

    /** Oxirgi 24 soat, soatma-soat. */
    public function hourly(): array
    {
        $from = now()->startOfHour()->subHours(23);
        $rows = DB::table('request_stats')->where('hour', '>=', $from)->get()->keyBy(fn ($r) => \Illuminate\Support\Carbon::parse($r->hour)->format('Y-m-d H'));
        $out = [];
        for ($i = 0; $i < 24; $i++) {
            $h = $from->copy()->addHours($i);
            $r = $rows[$h->format('Y-m-d H')] ?? null;
            $out[] = ['label' => $h->format('H:00'), 'hits' => $r->hits ?? 0, 'errors' => $r->errors ?? 0, 'avg' => $r && $r->hits ? (int) round($r->total_ms / $r->hits) : 0, 'max' => $r->max_ms ?? 0];
        }

        return $out;
    }

    public function events(int $n = 6)
    {
        return AuditLog::whereIn('action', ['auth.failed', 'auth.locked', 'import', 'backup.created', 'backup.restored', 'backup.failed', 'export.backup', 'user.created', 'user.deleted', 'quota.approved', 'settings.updated'])
            ->latest('id')->limit($n)->get();
    }

    public function images(): array
    {
        return ['count' => DepartmentImage::count(), 'kb' => (int) round(DepartmentImage::sum(DB::raw('length(data)')) / 1024)];
    }

    public function lastBackup(): ?Backup
    {
        return Backup::where('status', 'ok')->latest('id')->first();
    }
}
