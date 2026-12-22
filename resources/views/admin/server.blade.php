@extends('layouts.admin')
@section('title', __('app.server_status'))
@section('subtitle', __('app.last_check', ['t' => now()->format('H:i:s')]))
@section('actions')
    <span class="chip {{ $db['ok'] ? 'chip-ok' : 'chip-bad' }} self-center">{{ $db['ok'] ? __('app.online') : 'DB offline' }}</span>
    <a href="{{ route('server') }}" class="btn"><x-icon name="refresh" /> {{ __('app.refresh') }}</a>
@endsection
@section('content')
@php
    $meter = fn ($v) => $v === null ? 'bar-full' : ($v >= 90 ? 'bar-over' : ($v >= 70 ? 'bar-under' : 'bar-full'));
    $ramPct = $ram ? Fmt::pct($ram['used'], $ram['total']) : null;
    $maxHits = max(1, max(array_column($hours, 'hits'))); $maxAvg = max(1, max(array_column($hours, 'avg')));
@endphp
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach([
        [__('app.cpu'), $cpu, $cpu === null ? '—' : $cpu.'%', __('app.load_avg')],
        [__('app.ram'), $ramPct, $ram ? $ramPct.'%' : '—', $ram ? $ram['used'].' / '.$ram['total'].' MB' : __('app.unavailable')],
        [__('app.disk'), $disk['used_pct'] ?? null, $disk ? $disk['used_pct'].'%' : '—', $disk ? __('app.free_gb', ['n' => $disk['free_gb']]) : __('app.unavailable')],
        [__('app.db_size'), $dbSize['pct'], $dbSize['mb'] ? $dbSize['pct'].'%' : '—', $dbSize['mb'].' / '.$dbSize['limit'].' MB'],
    ] as [$label, $pct, $big, $sub])
        <div class="card card-pad"><div class="muted text-sm font-semibold">{{ $label }}</div><div class="mt-1 text-3xl font-extrabold">{{ $big }}</div><div class="progress my-2"><i class="{{ $meter($pct) }}" style="width: {{ (int) $pct }}%"></i></div><div class="muted text-xs">{{ $sub }}</div></div>
    @endforeach
</div>

<div class="mt-5 grid gap-5 lg:grid-cols-2">
    <section class="card card-pad">
        <h2 class="h2">{{ __('app.response_time') }} · 24 {{ __('app.hour') }}</h2>
        <div class="mt-4 flex h-28 items-end gap-1" role="img" aria-label="{{ __('app.response_time') }}">
            @foreach($hours as $h)<i title="{{ $h['label'] }}: {{ $h['avg'] }} ms" style="flex:1;border-radius:4px 4px 0 0;background:var(--brand);height: {{ max(4, (int) round($h['avg'] / $maxAvg * 100)) }}%;opacity: {{ $h['hits'] ? 1 : .25 }}"></i>@endforeach
        </div>
        <p class="muted mt-3 text-xs">{{ __('app.avg_peak', ['avg' => $avg, 'peak' => $peak]) }}</p>
    </section>
    <section class="card card-pad">
        <h2 class="h2">{{ __('app.request_count') }} · 24 {{ __('app.hour') }}</h2>
        <div class="mt-4 flex h-28 items-end gap-1" role="img" aria-label="{{ __('app.request_count') }}">
            @foreach($hours as $h)<i title="{{ $h['label'] }}: {{ $h['hits'] }}" style="flex:1;border-radius:4px 4px 0 0;background:var(--coral);height: {{ max(3, (int) round($h['hits'] / $maxHits * 100)) }}%;opacity: {{ $h['hits'] ? 1 : .25 }}"></i>@endforeach
        </div>
        <p class="muted mt-3 text-xs">{{ __('app.hits_errors', ['n' => $hits24, 'e' => $err24]) }}</p>
    </section>
</div>

<div class="mt-5 grid gap-5 lg:grid-cols-2">
    <section class="card card-pad">
        <h2 class="h2 mb-2">{{ __('app.environment') }}</h2>
        @foreach([['Hosting', $env['host']], [__('app.php'), 'PHP '.$env['php']], [__('app.app'), 'Laravel '.$env['laravel'].' · '.$env['app_env']], [__('app.database'), strtoupper($db['driver']).($env['sslmode'] && $db['driver'] === 'pgsql' ? ' · sslmode='.$env['sslmode'] : '')], [__('app.debug_mode'), $env['debug'] ? __('app.on') : __('app.off')]] as [$k, $v])
            <div class="row-line flex justify-between gap-3 py-2.5 text-sm"><span class="muted">{{ $k }}</span><b class="text-right">{{ $v }}</b></div>
        @endforeach
        @if($env['debug'] && $env['app_env'] === 'production')<p class="alert alert-bad mt-3">{{ __('app.debug_warn') }}</p>@endif
    </section>
    <section class="card card-pad">
        <h2 class="h2 mb-2">{{ __('app.recent_events') }}</h2>
        @forelse($events as $e)
            @php $bad = str_contains($e->action, 'failed') || str_contains($e->action, 'locked'); @endphp
            <div class="row-line flex items-center justify-between gap-3 py-2.5 text-sm"><span class="flex items-center gap-2"><span class="chip {{ $bad ? 'chip-bad' : 'chip-ok' }}">{{ $e->action }}</span><span>{{ \Illuminate\Support\Str::limit($e->description, 40) }}</span></span><span class="muted text-xs">{{ $e->created_at->format('d.m H:i') }}</span></div>
        @empty
            <p class="muted text-sm">{{ __('app.nothing_found') }}</p>
        @endforelse
    </section>
</div>
@endsection
