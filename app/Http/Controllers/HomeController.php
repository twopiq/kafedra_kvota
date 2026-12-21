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
        $counts = Department::withCount('employees')->pluck('employees_count', 'id');

        $matched = collect();
        if ($q !== '') {
            $like = '%'.mb_strtolower($q).'%';
            $matched = \App\Models\Employee::whereRaw('LOWER(full_name) LIKE ?', [$like])
                ->pluck('department_id')->unique();
            $rows = $rows->filter(fn ($r) => str_contains(mb_strtolower($r['department']->name), mb_strtolower($q))
                || $matched->contains($r['department']->id))->values();
        }

        return view('home', ['rows' => $rows, 'counts' => $counts, 'q' => $q]);
    }
}
