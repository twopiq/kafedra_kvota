<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Services\QuotaService;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request, QuotaService $quota)
    {
        $q = trim((string) $request->query('q', ''));
        $rows = $quota->rows();
        if (in_array($request->query('status'), ['under', 'full', 'over'], true)) {
            $rows = $rows->where('status', $request->query('status'))->values();
        }
        $counts = Department::withCount(['employees' => fn ($q) => $q->where('is_active', true)])->pluck('employees_count', 'id');

        $matched = collect();
        if ($q !== '') {
            $like = '%'.mb_strtolower($q).'%';
            $matched = \App\Models\Employee::where('is_active', true)->where('is_public', true)->whereRaw('LOWER(full_name) LIKE ?', [$like])
                ->pluck('department_id')->unique();
            $rows = $rows->filter(fn ($r) => str_contains(mb_strtolower($r['department']->name), mb_strtolower($q))
                || $matched->contains($r['department']->id))->values();
        }

        return view('home', ['rows' => $rows, 'counts' => $counts, 'q' => $q]);
    }
}
