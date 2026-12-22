<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\QuotaRequest;
use App\Support\Audit;
use Illuminate\Http\Request;

class QuotaRequestController extends Controller
{
    private const FIELDS = ['quota_professor', 'quota_dotsent', 'quota_katta', 'quota_assistent'];

    public function index(Request $request, \App\Services\QuotaService $quota)
    {
        $tab = in_array($request->query('tab'), ['approved', 'rejected'], true) ? $request->query('tab') : 'pending';
        $snapshots = \App\Models\QuotaSnapshot::latest('id')->get();
        $base = $snapshots->firstWhere('id', (int) $request->query('a')) ?? $snapshots->first();
        $now = $quota->rows()->map(fn ($r) => ['number' => $r['department']->number, 'name' => $r['department']->name, 'quota' => $r['quota'], 'occupied' => $r['occupied']])->keyBy('number');

        return view('requests', [
            'tab' => $tab,
            'counts' => QuotaRequest::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'items' => QuotaRequest::with(['department', 'user'])->where('status', $tab)->latest('id')->limit(50)->get(),
            'snapshots' => $snapshots, 'base' => $base, 'now' => $now,
            'then' => $base ? collect($base->data)->keyBy('number') : collect(),
        ]);
    }

    /** Kafedra mudiri (yoki moderator) kvota o'zgartirishni so'raydi. */
    public function store(Request $request, Department $department)
    {
        abort_unless($request->user()->canManage($department), 403);
        $data = $request->validate([
            'quota_professor' => 'required|numeric|min:0|max:999',
            'quota_dotsent' => 'required|numeric|min:0|max:999',
            'quota_katta' => 'required|numeric|min:0|max:999',
            'quota_assistent' => 'required|numeric|min:0|max:999',
            'reason' => 'required|string|min:5|max:500',
        ]);
        $r = QuotaRequest::create([
            'department_id' => $department->id, 'user_id' => $request->user()->id,
            'payload' => array_intersect_key($data, array_flip(self::FIELDS)), 'reason' => $data['reason'],
        ]);
        Audit::record('quota.requested', $data['reason'], 'quota_request', $r->id, $department->id, ['new' => $r->payload]);

        return back()->with('ok', __('app.request_sent'));
    }

    public function decide(Request $request, QuotaRequest $quotaRequest)
    {
        abort_unless($quotaRequest->status === 'pending', 409);
        $data = $request->validate(['decision' => 'required|in:approve,reject', 'note' => 'nullable|string|max:500']);
        $approve = $data['decision'] === 'approve';

        if ($approve) {
            $d = $quotaRequest->department;
            $old = $d->only(self::FIELDS);
            $d->update($quotaRequest->payload);
            Audit::record('quota.approved', $d->name, 'department', $d->id, $d->id, ['old' => $old, 'new' => $quotaRequest->payload]);
        } else {
            Audit::record('quota.rejected', $quotaRequest->department->name, 'quota_request', $quotaRequest->id, $quotaRequest->department_id);
        }
        $quotaRequest->update([
            'status' => $approve ? 'approved' : 'rejected', 'decided_by' => $request->user()->id,
            'decision_note' => $data['note'] ?? null, 'decided_at' => now(),
        ]);

        return back()->with('ok', __('app.saved'));
    }
}
