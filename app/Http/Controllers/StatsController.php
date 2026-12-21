<?php

namespace App\Http\Controllers;

use App\Services\QuotaService;
use Illuminate\Http\Request;

class StatsController extends Controller
{
    public function index(Request $request, QuotaService $quota)
    {
        $all = $quota->rows();
        $filter = in_array($request->query('status'), ['under', 'full', 'over'], true) ? $request->query('status') : null;

        return view('stats', [
            'counts' => ['under' => $all->where('status', 'under')->count(), 'full' => $all->where('status', 'full')->count(), 'over' => $all->where('status', 'over')->count()],
            'rows' => $filter ? $all->where('status', $filter)->values() : $all,
            'totals' => $quota->totals($all),
            'filter' => $filter,
        ]);
    }
}
