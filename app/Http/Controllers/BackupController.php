<?php

namespace App\Http\Controllers;

use App\Models\Backup;
use App\Models\Setting;
use App\Services\BackupService;
use App\Support\Audit;
use Illuminate\Http\Request;

class BackupController extends Controller
{
    public function index()
    {
        $list = Backup::with('user')->latest('id')->limit(30)->get();
        $days = (int) Setting::get('backup_retention_days', '30');

        return view('admin.backups', [
            'list' => $list,
            'last' => $list->firstWhere('status', 'ok'),
            'count' => Backup::where('status', 'ok')->count(),
            'totalMb' => round(Backup::sum('size') / 1048576, 1),
            'days' => $days,
        ]);
    }

    public function store(Request $request, BackupService $svc)
    {
        $b = $svc->create('manual', $request->user());
        Audit::record($b->status === 'ok' ? 'backup.created' : 'backup.failed', $b->note ?: number_format($b->size / 1024, 0).' KB', 'backup', $b->id);

        return back()->with($b->status === 'ok' ? 'ok' : 'warn', $b->status === 'ok' ? __('app.backup_done') : __('app.backup_failed'));
    }

    public function download(Backup $backup)
    {
        abort_unless($backup->status === 'ok' && $backup->data, 404);
        Audit::record('export.backup', '#'.$backup->id, 'backup', $backup->id);

        return response()->streamDownload(fn () => print(base64_decode($backup->data)), 'zaxira-'.$backup->created_at->format('Y-m-d_H-i').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function restore(Request $request, Backup $backup, BackupService $svc)
    {
        $request->validate(['password' => 'required|current_password']);
        abort_unless($backup->status === 'ok', 404);
        try {
            $r = $svc->restore($backup, $request->user());
        } catch (\Throwable $e) {
            report($e);
            Audit::record('backup.failed', 'Tiklash: '.$e->getMessage(), 'backup', $backup->id);

            return back()->withErrors(['password' => __('app.restore_failed')]);
        }
        Audit::record('backup.restored', '#'.$backup->id.': '.$r['departments'].' kafedra, '.$r['employees'].' xodim', 'backup', $backup->id);

        return back()->with('ok', __('app.restored_backup', $r));
    }

    public function settings(Request $request)
    {
        $data = $request->validate(['backup_retention_days' => 'required|integer|min:1|max:365']);
        Setting::put('backup_retention_days', (string) $data['backup_retention_days']);
        Audit::record('settings.updated', 'backup_retention_days='.$data['backup_retention_days']);

        return back()->with('ok', __('app.saved'));
    }
}
