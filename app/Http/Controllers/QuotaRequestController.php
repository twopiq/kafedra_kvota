<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\QuotaRequest;
use App\Support\Audit;
use Illuminate\Http\Request;

class QuotaRequestController extends Controller
{
    private const FIELDS = ['quota_professor', 'quota_dotsent', 'quota_katta', 'quota_assistent'];

    public function index()
    {
        return view('requests', [
            'pending' => QuotaRequest::with(['department', 'user'])->where('status', 'pending')->latest()->get(),
            'done' => QuotaRequest::with(['department', 'user'])->where('status', '!=', 'pending')->latest('decided_at')->limit(30)->get(),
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
