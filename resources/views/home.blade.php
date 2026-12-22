@extends('layouts.app')
@section('title', __('app.departments'))
@section('content')
@php $cur = request('status'); $keep = array_filter(['q' => $q]); @endphp
<section class="hero p-6 sm:p-9">
    <h1 class="text-2xl font-extrabold sm:text-4xl">{{ __('app.hero_title') }}</h1>
    <p class="mt-2 opacity-80">{{ __('app.hero_sub', ['n' => $total]) }}</p>
    <div class="mt-6 flex flex-wrap items-end justify-between gap-5">
        <form method="GET" class="flex w-full max-w-xl gap-2">
            @if($cur)<input type="hidden" name="status" value="{{ $cur }}">@endif
            <div class="relative flex-1">
                <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 muted"><x-icon name="search" /></span>
                <input name="q" value="{{ $q }}" placeholder="{{ __('app.search_ph') }}" class="input" style="padding-left:44px; border:0; color:#161336; background:#fff" aria-label="{{ __('app.search') }}">
            </div>
            <button class="btn" style="background:#FF6B4A;border-color:#FF6B4A;color:#1B1650">{{ __('app.search') }}</button>
        </form>
        <div class="flex gap-3">
            <div class="hero-stat"><div class="text-2xl font-extrabold">{{ Fmt::n($totals['quota']) }}</div><div class="text-xs opacity-80">{{ __('app.total_shtat') }}</div></div>
            <div class="hero-stat"><div class="text-2xl font-extrabold">{{ Fmt::n($totals['occupied']) }}</div><div class="text-xs opacity-80">{{ __('app.occupied_lbl') }}</div></div>
            <div class="hero-stat"><div class="text-2xl font-extrabold">{{ Fmt::n(max(0, $totals['diff'])) }}</div><div class="text-xs opacity-80">{{ __('app.vacant_lbl') }}</div></div>
        </div>
    </div>
</section>

<div class="mt-5 flex flex-wrap items-center gap-2">
    <a href="{{ route('home', $keep) }}" class="pill {{ $cur ? '' : 'on' }}">{{ __('app.all') }} · {{ $total }}</a>
    @foreach(['under', 'full', 'over'] as $st)
        <a href="{{ route('home', $keep + ['status' => $st]) }}" class="pill {{ $cur === $st ? 'on' : '' }}">{{ __('app.st.'.$st) }} · {{ $status[$st] }}</a>
    @endforeach
    @if(auth()->check() && auth()->user()->isAdmin())
        <button type="button" onclick="openDept()" class="btn btn-soft ml-auto"><x-icon name="plus" /> {{ __('app.add_department') }}</button>
    @endif
</div>

@if($rows->isEmpty())
    <p class="card card-pad mt-5 text-center muted">{{ __('app.nothing_found') }}</p>
@endif

<div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
    @foreach($rows as $r)
        @php $d = $r['department']; $pct = Fmt::pct($r['occupied'], $r['quota']); @endphp
        <a href="{{ route('departments.show', $d) }}" class="card group block overflow-hidden transition hover:-translate-y-0.5" style="box-shadow:0 8px 24px -16px rgba(27,22,80,.35)">
            <div class="relative h-28 overflow-hidden" style="background: {{ $d->color }}">
                @include('partials.dept-cover', ['department' => $d])
                <div class="absolute inset-0" style="background: linear-gradient(135deg, rgba(0,0,0,.28), rgba(0,0,0,.05))"></div>
                <span class="absolute left-4 top-3 text-4xl font-extrabold text-white" style="text-shadow:0 1px 8px rgba(0,0,0,.3)">{{ sprintf('%02d', $d->number) }}</span>
            </div>
            <div class="p-4">
                <h2 class="min-h-[3.2rem] font-extrabold leading-snug group-hover:underline">{{ $d->name }}</h2>
                <div class="mt-2">@include('partials.quota-badge', ['status' => $r['status']])</div>
                <div class="mt-3 flex items-baseline justify-between text-sm">
                    <span class="muted">{{ __('app.occupancy') }}</span>
                    <span class="font-extrabold">{{ Fmt::n($r['occupied']) }} / {{ Fmt::n($r['quota']) }}</span>
                </div>
                <div class="progress mt-2"><i class="bar-{{ $r['status'] }}" style="width: {{ $pct }}%"></i></div>
            </div>
        </a>
    @endforeach
</div>
@if(auth()->check() && auth()->user()->isAdmin())@include('partials.dept-modal')@endif
@endsection
