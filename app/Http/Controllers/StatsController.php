<?php

namespace App\Http\Controllers;

use App\Services\QuotaService;
use Illuminate\Http\Request;

class StatsController extends Controller
{
    public function index(Request $request, QuotaService $quota)
    {
        $all = $quota->rows();
        $q = trim((string) $request->query('q', ''));
        $filter = in_array($request->query('status'), ['under', 'full', 'over'], true) ? $request->query('status') : null;

        return view('stats', [
            'counts' => ['under' => $all->where('status', 'under')->count(), 'full' => $all->where('status', 'full')->count(), 'over' => $all->where('status', 'over')->count()],
            'rows' => $all->when($filter, fn ($c) => $c->where('status', $filter))
                ->when($q !== '', fn ($c) => $c->filter(fn ($r) => str_contains(mb_strtolower($r['department']->name), mb_strtolower($q))))->values(),
            'q' => $q,
            'totals' => $quota->totals($all), 'all' => $all,
            'filter' => $filter,
        ]);
    }
}
