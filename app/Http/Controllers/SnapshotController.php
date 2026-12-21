<?php

namespace App\Http\Controllers;

use App\Models\QuotaSnapshot;
use App\Services\QuotaService;
use App\Support\Audit;
use Illuminate\Http\Request;

class SnapshotController extends Controller
{
    private function pack(QuotaService $quota): array
    {
        return $quota->rows()->map(fn ($r) => [
            'number' => $r['department']->number, 'name' => $r['department']->name,
            'quota' => $r['quota'], 'occupied' => $r['occupied'], 'status' => $r['status'],
        ])->all();
    }

    public function index(Request $request, QuotaService $quota)
    {
        $snapshots = QuotaSnapshot::latest('id')->get();
        $base = $snapshots->firstWhere('id', (int) $request->query('a')) ?? $snapshots->first();
        $now = collect($this->pack($quota))->keyBy('number');
        $then = $base ? collect($base->data)->keyBy('number') : collect();

        return view('history', ['snapshots' => $snapshots, 'base' => $base, 'now' => $now, 'then' => $then]);
    }

    public function store(Request $request, QuotaService $quota)
    {
        $data = $request->validate(['label' => 'required|string|max:100']);
        $s = QuotaSnapshot::create(['label' => $data['label'], 'user_id' => $request->user()->id, 'data' => $this->pack($quota)]);
        Audit::record('snapshot.created', $s->label, 'snapshot', $s->id);

        return redirect()->route('history', ['a' => $s->id])->with('ok', __('app.saved'));
    }

    public function destroy(QuotaSnapshot $snapshot)
    {
        Audit::record('snapshot.deleted', $snapshot->label, 'snapshot', $snapshot->id);
        $snapshot->delete();

        return redirect()->route('history')->with('ok', __('app.deleted'));
    }
}
