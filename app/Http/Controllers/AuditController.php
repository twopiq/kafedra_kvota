<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $group = $request->query('guruh');
        $logs = AuditLog::query()
            ->when(in_array($group, ['employee', 'department', 'user', 'auth', 'export', 'import', 'quota', 'snapshot', 'backup', 'settings'], true), fn ($q) => $q->where('action', 'like', $group.'%'))
            ->when(($q = trim((string) $request->query('q', ''))) !== '', function ($x) use ($q) {
                $like = '%'.mb_strtolower($q).'%';
                $x->where(fn ($w) => $w->whereRaw('LOWER(description) LIKE ?', [$like])->orWhereRaw('LOWER(user_label) LIKE ?', [$like])->orWhereRaw('LOWER(action) LIKE ?', [$like]));
            })
            ->latest('id')->paginate(40)->withQueryString();

        return view('audit', ['logs' => $logs, 'group' => $group, 'q' => trim((string) $request->query('q', ''))]);
    }
}
