@extends('layouts.admin')
@section('title', __('app.requests_history'))
@section('subtitle', __('app.requests_sub'))
@section('content')
@php
    $names = ['quota_professor' => 'professor', 'quota_dotsent' => 'dotsent', 'quota_katta' => 'katta_oqituvchi', 'quota_assistent' => 'assistent'];
    $isAdmin = auth()->user()->isAdmin();
    $tabs = ['pending' => __('app.pending'), 'approved' => __('app.approved'), 'rejected' => __('app.rejected')];
@endphp
<div class="mb-5 flex flex-wrap gap-2">
    @foreach($tabs as $t => $label)<a href="{{ route('requests', ['tab' => $t]) }}" class="pill {{ $tab === $t ? 'on' : '' }}">{{ $label }}@if($t === 'pending') · {{ $counts['pending'] ?? 0 }}@endif</a>@endforeach
</div>

<div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_380px]">
    <div class="space-y-4">
        @forelse($items as $r)
            <section class="card card-pad">
                <h2 class="font-semibold"><a href="{{ route('departments.show', $r->department) }}" class="hover:underline">{{ $r->department->number }}. {{ $r->department->name }}</a></h2>
                <p class="muted mt-1 text-xs">{{ $r->user?->name }} · {{ $r->created_at->format('d.m.Y') }}</p>
                <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach($names as $f => $pos)
                        @php $old = (float) $r->department->{$f}; $new = (float) $r->payload[$f]; $changed = abs($old - $new) > 0.001; @endphp
                        <div class="rounded-xl p-3" style="background:var(--tint)">
                            <div class="muted text-xs font-semibold">{{ __('app.pos.'.$pos) }}</div>
                            <div class="mt-1 font-semibold">@if($changed){{ Fmt::n($old) }} → {{ Fmt::n($new) }}@else<span class="muted">{{ __('app.unchanged') }}</span>@endif</div>
                        </div>
                    @endforeach
                </div>
                <p class="mt-3 text-sm"><span class="muted">{{ __('app.reason') }}:</span> {{ $r->reason }}</p>
                @if($r->status !== 'pending' && $r->decision_note)<p class="muted mt-1 text-sm">{{ $r->decision_note }}</p>@endif
                @if($r->status === 'pending' && $isAdmin)
                    <form method="POST" action="{{ route('requests.decide', $r) }}" class="mt-4 flex flex-wrap gap-2">@csrf
                        <input name="note" placeholder="{{ __('app.note') }}" class="input" style="max-width:260px">
                        <button name="decision" value="approve" class="btn btn-primary"><x-icon name="check" /> {{ __('app.approve') }}</button>
                        <button name="decision" value="reject" class="btn btn-danger">{{ __('app.reject') }}</button>
                    </form>
                @endif
            </section>
        @empty
            <p class="card card-pad text-center muted">{{ __('app.no_requests') }}</p>
        @endforelse
    </div>

    <aside class="card card-pad">
        <h2 class="h2">{{ __('app.year_history') }}</h2>
        @if($snapshots->isNotEmpty())
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach($snapshots->take(4) as $s)<a href="{{ route('requests', ['tab' => $tab, 'a' => $s->id]) }}" class="pill {{ $base && $base->id === $s->id ? 'on' : '' }}">{{ $s->label }}</a>@endforeach
            </div>
        @endif
        @if($isAdmin)
            <form method="POST" action="{{ route('history.store') }}" class="mt-3 flex gap-2">@csrf
                <input name="label" required maxlength="100" placeholder="{{ __('app.snapshot_label') }}" class="input">
                <button class="btn btn-soft" title="{{ __('app.snapshot') }}"><x-icon name="plus" /></button>
            </form>
        @endif
        @if($base)
            <div class="mt-4">
                @foreach($now as $num => $n)
                    @php $t = $then[$num] ?? null; $dq = $t ? round($n['quota'] - $t['quota'], 2) : null; @endphp
                    <div class="row-line flex items-center justify-between gap-2 py-2.5 text-sm">
                        <span class="font-semibold">{{ $num }}-{{ __('app.kafedra_word') }}</span>
                        <span class="flex items-center gap-2">
                            <span>{{ $t ? Fmt::n($t['quota']) : '—' }} → {{ Fmt::n($n['quota']) }}</span>
                            @if($dq)<span class="chip {{ $dq > 0 ? 'chip-ok' : 'chip-bad' }}">{{ $dq > 0 ? '+' : '' }}{{ Fmt::n($dq) }}</span>@endif
                        </span>
                    </div>
                @endforeach
            </div>
            @if($isAdmin)<form method="POST" action="{{ route('history.destroy', $base) }}" class="mt-3" onsubmit="return confirm('{{ __('app.confirm_delete') }}')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">{{ __('app.delete') }}: {{ $base->label }}</button></form>@endif
        @else
            <p class="muted mt-3 text-sm">{{ __('app.no_snapshots') }}</p>
        @endif
    </aside>
</div>
@endsection
