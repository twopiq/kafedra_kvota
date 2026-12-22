@extends('layouts.app')
@section('title', __('app.departments'))
@section('content')
@php
    $cur = request('status'); $keep = array_filter(['q' => $q]);
    $isAdmin = auth()->check() && auth()->user()->isAdmin();
    $pctAll = Fmt::pct($totals['occupied'], $totals['quota']);
    $pos = ['professor', 'dotsent', 'katta_oqituvchi', 'assistent'];
@endphp
<div class="mb-5 flex flex-wrap items-start justify-between gap-3">
    <div>
        <h1 class="h1">{{ __('app.departments') }}</h1>
        <p class="muted mt-1 text-sm">{{ __('app.academic_sub', ['y' => \App\Models\Setting::get('academic_year')]) }}</p>
    </div>
    <div class="no-print flex flex-wrap gap-2">
        @auth<a href="{{ route('export.stats') }}" class="btn"><x-icon name="download" size="16" /> Excel</a>@endauth
        <button onclick="window.print()" class="btn"><x-icon name="printer" size="16" /> {{ __('app.print') }}</button>
        @if($isAdmin)<button type="button" onclick="openDept()" class="btn btn-primary"><x-icon name="plus" size="16" /> {{ __('app.add_department') }}</button>@endif
    </div>
</div>

<div class="stats">
    <div class="stat"><div class="k">{{ __('app.kpi_depts') }}</div><div class="v">{{ $total }}</div><div class="s">{{ __('app.kpi_all_active') }}</div></div>
    <div class="stat"><div class="k">{{ __('app.kpi_total') }}</div><div class="v">{{ Fmt::n($totals['quota']) }}</div><div class="s">{{ __('app.kpi_quota_given') }}</div></div>
    <div class="stat"><div class="k">{{ __('app.kpi_busy') }}</div><div class="v">{{ Fmt::n($totals['occupied']) }}</div><div class="s">{{ __('app.kpi_filled_pct', ['p' => round($pctAll)]) }}</div></div>
    <div class="stat"><div class="k">{{ __('app.kpi_free') }}</div><div class="v">{{ Fmt::n(max(0, $totals['diff'])) }}</div><div class="s">{{ __('app.kpi_free_in', ['n' => $status['under']]) }}</div></div>
</div>

<div class="no-print mt-5 flex flex-wrap items-center justify-between gap-3">
    <form method="GET" class="relative w-full sm:max-w-xs">
        @if($cur)<input type="hidden" name="status" value="{{ $cur }}">@endif
        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 muted"><x-icon name="search" size="16" /></span>
        <input name="q" value="{{ $q }}" placeholder="{{ __('app.search_ph') }}" class="input" style="padding-left:38px" aria-label="{{ __('app.search') }}">
    </form>
    <div class="segf">
        <a href="{{ route('home', $keep) }}" class="pill {{ $cur ? '' : 'on' }}">{{ __('app.all') }} {{ $total }}</a>
        @foreach(['under', 'full', 'over'] as $st)
            <a href="{{ route('home', $keep + ['status' => $st]) }}" class="pill {{ $cur === $st ? 'on' : '' }}">{{ __('app.st_s.'.$st) }} {{ $status[$st] }}</a>
        @endforeach
    </div>
</div>

<div class="card tbl-wrap mt-3 overflow-hidden">
    <table class="tbl">
        <thead>
            <tr>
                <th class="hide-sm">№</th><th>{{ __('app.department') }}</th>
                @foreach($pos as $p)<th class="hidden lg:table-cell">{{ __('app.pos_short.'.$p) }}</th>@endforeach
                <th>{{ __('app.col_band_shtat') }}</th>
                <th class="hidden md:table-cell">{{ __('app.col_fill') }}</th>
                <th>{{ __('app.col_status') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $r)
                @php $d = $r['department']; $pct = Fmt::pct($r['occupied'], $r['quota']); @endphp
                <tr>
                    <td class="muted num hide-sm">{{ $d->number }}</td>
                    <td class="font-medium"><a href="{{ route('departments.show', $d) }}" class="hover:underline" style="min-height:44px;display:inline-flex;align-items:center">{{ $d->name }}</a></td>
                    @foreach($pos as $p)<td class="num hidden lg:table-cell">{{ Fmt::n($r['positions'][$p]['quota']) }}</td>@endforeach
                    <td class="num whitespace-nowrap font-semibold">{{ Fmt::n($r['occupied']) }} / {{ Fmt::n($r['quota']) }}</td>
                    <td class="hidden md:table-cell" style="min-width:130px"><div class="progress"><i class="bar-{{ $r['status'] }}" style="width: {{ $pct }}%"></i></div></td>
                    <td>@include('partials.quota-badge', ['status' => $r['status'], 'short' => true])</td>
                </tr>
            @empty
                <tr><td colspan="9" class="py-10 text-center muted">{{ __('app.nothing_found') }}</td></tr>
            @endforelse
        </tbody>
        @if($rows->isNotEmpty())
        <tfoot>
            <tr>
                <td class="hide-sm"></td><td>{{ __('app.total') }}</td>
                @foreach($pos as $p)<td class="num hidden lg:table-cell">{{ Fmt::n($rows->sum(fn ($r) => $r['positions'][$p]['quota'])) }}</td>@endforeach
                <td class="num whitespace-nowrap">{{ Fmt::n($rows->sum('occupied')) }} / {{ Fmt::n($rows->sum('quota')) }}</td>
                <td class="hidden md:table-cell"></td><td></td>
            </tr>
        </tfoot>
        @endif
    </table>
</div>
@if($isAdmin)@include('partials.dept-modal')@endif
@endsection
