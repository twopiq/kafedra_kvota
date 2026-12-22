<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\QuotaRequest;
use App\Services\BackupService;
use App\Services\QuotaService;
use App\Services\ServerStatus;

class AdminController extends Controller
{
    public function dashboard(QuotaService $quota, ServerStatus $srv, BackupService $backups)
    {
        $backups->ensureDaily(); // kuniga bir marta avtomatik zaxira (cron kerak emas)
        $rows = $quota->rows();
        $t = $quota->totals($rows);
        $db = $srv->db();
        $last = $srv->lastBackup();

        return view('admin.dashboard', [
            'totals' => $t,
            'pending' => QuotaRequest::where('status', 'pending')->count(),
            'lastBackup' => $last,
            'db' => $db,
            'over' => $rows->where('status', 'over')->count(),
            'failedLogins' => AuditLog::where('action', 'auth.failed')->where('created_at', '>=', now()->subDay())->count(),
            'images' => $srv->images(),
            'backupAgeHours' => $last ? (int) $last->created_at->diffInHours(now()) : null,
        ]);
    }

    public function server(ServerStatus $srv)
    {
        $hours = $srv->hourly();

        return view('admin.server', [
            'db' => $srv->db(), 'cpu' => $srv->cpu(), 'ram' => $srv->ram(), 'disk' => $srv->disk(), 'dbSize' => $srv->dbSize(),
            'hours' => $hours, 'events' => $srv->events(8), 'images' => $srv->images(),
            'hits24' => array_sum(array_column($hours, 'hits')), 'err24' => array_sum(array_column($hours, 'errors')),
            'avg' => ($h = array_sum(array_column($hours, 'hits'))) ? (int) round(array_sum(array_map(fn ($x) => $x['avg'] * $x['hits'], $hours)) / $h) : 0,
            'peak' => max(array_column($hours, 'max')),
            'env' => [
                'host' => parse_url(config('app.url'), PHP_URL_HOST) ?: request()->getHost(),
                'php' => PHP_VERSION, 'laravel' => app()->version(), 'app_env' => app()->environment(),
                'debug' => config('app.debug'), 'sslmode' => config('database.connections.pgsql.sslmode'),
            ],
        ]);
    }
}
