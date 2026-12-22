@extends('layouts.app')
@section('title', __('app.stats'))
@section('content')
@php $isAdmin = auth()->check() && auth()->user()->isAdmin(); $tiles = ['under', 'full', 'over']; @endphp
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <h1 class="h1">{{ __('app.stats') }}</h1>
    <div class="no-print flex gap-2">
        @auth<a href="{{ route('export.stats') }}" class="btn"><x-icon name="download" /> Excel</a>@endauth
        <button onclick="window.print()" class="btn"><x-icon name="printer" /> {{ __('app.print') }}</button>
    </div>
</div>

<div class="grid gap-4 sm:grid-cols-3">
    @foreach($tiles as $st)
        <a href="{{ $filter === $st ? route('stats', array_filter(['q' => $q])) : route('stats', array_filter(['status' => $st, 'q' => $q])) }}" class="tile tile-{{ $st }} {{ $filter === $st ? 'ring-2 ring-[var(--brand)]' : '' }}">
            <div class="font-extrabold">{{ __('app.st.'.$st) }}</div>
            <div class="my-2 text-4xl font-extrabold">{{ $counts[$st] }}</div>
            <div class="text-xs font-semibold">{{ __('app.department_unit') }}</div>
        </a>
    @endforeach
</div>

<div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    @foreach($totals['positions'] as $pos => $p)
        <div class="card card-pad"><div class="muted text-sm font-semibold">{{ __('app.pos.'.$pos) }}</div><div class="mt-2 text-3xl font-extrabold">{{ Fmt::n($p['quota']) }}</div><div class="mt-1 text-xs font-bold" style="color:var(--brand)">{{ __('app.shtat_quota') }}</div></div>
    @endforeach
</div>

<div class="mt-5 grid gap-5 lg:grid-cols-3">
    <section class="card card-pad lg:col-span-2">
        <h2 class="h2 mb-4">{{ __('app.occupancy_by_dept') }}</h2>
        <form method="GET" class="no-print mb-4 flex gap-2">
            @if($filter)<input type="hidden" name="status" value="{{ $filter }}">@endif
            <input name="q" value="{{ $q }}" placeholder="{{ __('app.department') }}..." class="input"><button class="btn btn-soft">{{ __('app.search') }}</button>
        </form>
        <div class="space-y-3">
            @forelse($rows as $r)
                @php $d = $r['department']; @endphp
                <a href="{{ route('departments.show', $d) }}" class="grid items-center gap-x-4 gap-y-1 text-sm sm:grid-cols-[minmax(0,1fr)_minmax(120px,38%)_96px]">
                    <span class="font-semibold">{{ $d->number }}. {{ $d->name }}</span>
                    <span class="progress"><i class="bar-{{ $r['status'] }}" style="width: {{ Fmt::pct($r['occupied'], $r['quota']) }}%"></i></span>
                    <span class="font-extrabold sm:text-right">{{ Fmt::n($r['occupied']) }} / {{ Fmt::n($r['quota']) }}</span>
                </a>
            @empty
                <p class="muted text-sm">{{ __('app.nothing_found') }}</p>
            @endforelse
        </div>
        <p class="field-hint mt-4">{{ __('app.quota_note') }}</p>
    </section>

    @php $vac = $all->flatMap(fn ($r) => collect($r['positions'])->map(fn ($p, $pos) => ['d' => $r['department'], 'pos' => $pos, 'free' => $p['diff']])->filter(fn ($x) => $x['free'] > 0))->sortByDesc('free')->values()->take(8); @endphp
    <section class="card card-pad self-start">
        <h2 class="h2 mb-3">{{ __('app.top_vacancies') }}</h2>
        @forelse($vac as $v)
            <a href="{{ route('departments.show', $v['d']) }}" class="row-line flex items-center justify-between gap-3 py-3 text-sm">
                <span><span class="font-bold">{{ $v['d']->name }}</span><span class="muted block text-xs">{{ __('app.pos.'.$v['pos']) }} · {{ $v['d']->number }}</span></span>
                <span class="chip chip-warn">{{ Fmt::n($v['free']) }} {{ __('app.shtat') }}</span>
            </a>
        @empty
            <p class="muted text-sm">{{ __('app.no_vacancies') }}</p>
        @endforelse
    </section>
</div>

<section class="card mt-5 overflow-hidden">
    <div class="tbl-wrap">
    <table class="tbl">
        <thead>
            <tr>
                <th>№</th><th>{{ __('app.department') }}</th>
                @foreach(array_keys(\App\Services\QuotaService::MAP) as $pos)<th class="text-center">{{ __('app.pos.'.$pos) }}<br><span class="font-semibold">{{ __('app.quota_short') }} / {{ __('app.occupied_short') }}</span></th>@endforeach
                <th class="text-center">{{ __('app.total') }}</th><th class="text-center">±</th><th>{{ __('app.status') }}</th>@if($isAdmin)<th class="no-print"></th>@endif
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $r)
                @php
                    $d = $r['department'];
                    $payload = ['url' => route('departments.quota', $d), 'delete' => route('departments.destroy', $d), 'number' => $d->number, 'name' => $d->name, 'color' => $d->color, 'quota_professor' => (float) $d->quota_professor, 'quota_dotsent' => (float) $d->quota_dotsent, 'quota_katta' => (float) $d->quota_katta, 'quota_assistent' => (float) $d->quota_assistent];
                @endphp
                <tr>
                    <td class="muted">{{ $d->number }}</td>
                    <td class="font-bold"><a href="{{ route('departments.show', $d) }}" class="hover:underline">{{ $d->name }}</a></td>
                    @foreach($r['positions'] as $p)
                        <td class="text-center">{{ Fmt::n($p['quota']) }} / <b style="color:var(--{{ ['under' => 'warn', 'full' => 'ok', 'over' => 'bad'][$p['status']] }})">{{ Fmt::n($p['occupied']) }}</b></td>
                    @endforeach
                    <td class="text-center font-bold">{{ Fmt::n($r['occupied']) }} / {{ Fmt::n($r['quota']) }}</td>
                    <td class="text-center">{{ $r['diff'] > 0 ? '+' : '' }}{{ Fmt::n($r['diff']) }}</td>
                    <td>@include('partials.quota-badge', ['status' => $r['status']])</td>
                    @if($isAdmin)<td class="no-print"><button type="button" title="{{ __('app.edit') }}" data-quota="{{ json_encode($payload, JSON_UNESCAPED_UNICODE) }}" onclick="openDept(JSON.parse(this.dataset.quota))" class="btn btn-soft btn-sm">{{ __('app.edit') }}</button></td>@endif
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="font-extrabold">
                <td></td><td>{{ __('app.total') }}</td>
                @foreach($totals['positions'] as $p)<td class="text-center">{{ Fmt::n($p['quota']) }} / {{ Fmt::n($p['occupied']) }}</td>@endforeach
                <td class="text-center">{{ Fmt::n($totals['occupied']) }} / {{ Fmt::n($totals['quota']) }}</td><td class="text-center">{{ $totals['diff'] > 0 ? '+' : '' }}{{ Fmt::n($totals['diff']) }}</td><td></td>@if($isAdmin)<td class="no-print"></td>@endif
            </tr>
        </tfoot>
    </table>
    </div>
</section>

@if($isAdmin)
@include('partials.dept-modal')
@endif
@endsection
