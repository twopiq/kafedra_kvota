@extends('layouts.admin')
@section('title', __('app.admin_panel'))
@section('subtitle', __('app.admin_sub'))
@section('actions')
    <form method="POST" action="{{ route('backups.store') }}">@csrf<button class="btn btn-primary"><x-icon name="database" /> {{ __('app.backup_now') }}</button></form>
@endsection
@section('content')
@php
    $attention = [];
    if ($pending) $attention[] = ['warn', __('app.att_requests', ['n' => $pending]), route('requests')];
    if ($over) $attention[] = ['bad', __('app.att_over', ['n' => $over]), route('stats', ['status' => 'over'])];
    if ($failedLogins >= 3) $attention[] = ['bad', __('app.att_failed_logins', ['n' => $failedLogins]), route('audit', ['guruh' => 'auth'])];
    if ($backupAgeHours === null || $backupAgeHours > 26) $attention[] = ['warn', __('app.att_backup'), route('backups')];
    $stable = $db['ok'] && $backupAgeHours !== null && $backupAgeHours <= 26;
@endphp
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div class="card card-pad"><div class="muted text-sm font-semibold">{{ __('app.overall_state') }}</div><div class="mt-2 text-2xl font-semibold">{{ $stable ? __('app.stable') : __('app.needs_attention') }}</div><span class="chip {{ $stable ? 'chip-ok' : 'chip-warn' }} mt-2">{{ $db['ok'] ? 'OK' : 'DB!' }}</span></div>
    <div class="card card-pad"><div class="muted text-sm font-semibold">{{ __('app.total_shtat') }}</div><div class="mt-2 text-2xl font-semibold">{{ Fmt::n($totals['quota']) }}</div><div class="mt-1 text-xs font-semibold" style="color:var(--brand)">{{ Fmt::n($totals['occupied']) }} {{ __('app.occupied_lbl') }}</div></div>
    <div class="card card-pad"><div class="muted text-sm font-semibold">{{ __('app.pending_requests') }}</div><div class="mt-2 text-2xl font-semibold">{{ $pending }}</div><a href="{{ route('requests') }}" class="mt-1 block text-xs font-semibold" style="color:var(--brand)">{{ __('app.open') }}</a></div>
    <div class="card card-pad"><div class="muted text-sm font-semibold">{{ __('app.last_backup') }}</div><div class="mt-2 text-2xl font-semibold">{{ $lastBackup ? $lastBackup->created_at->format('H:i') : '—' }}</div><div class="mt-1 text-xs font-semibold" style="color:var(--brand)">{{ $lastBackup ? $lastBackup->created_at->format('d.m.Y') : __('app.none_yet') }}</div></div>
</div>

<div class="mt-5 grid gap-5 lg:grid-cols-2">
    <section class="card card-pad">
        <h2 class="h2 mb-2">{{ __('app.services_state') }}</h2>
        @foreach([
            ['Veb-ilova', 'Laravel '.app()->version().' · PHP '.PHP_VERSION, true],
            [__('app.database'), strtoupper($db['driver']).' · '.$db['ms'].' ms', $db['ok']],
            [__('app.dept_images'), $images['count'].' · '.$images['kb'].' KB', true],
            [__('app.backup_schedule'), __('app.daily_auto'), $backupAgeHours !== null && $backupAgeHours <= 26],
        ] as [$name, $info, $ok])
            <div class="row-line flex items-center justify-between gap-3 py-3 text-sm"><span><b>{{ $name }}</b><span class="muted block text-xs">{{ $info }}</span></span><span class="chip {{ $ok ? 'chip-ok' : 'chip-warn' }}">{{ $ok ? 'OK' : '!' }}</span></div>
        @endforeach
    </section>
    <section class="card card-pad">
        <h2 class="h2 mb-2">{{ __('app.needs_attention_h') }}</h2>
        @forelse($attention as [$tone, $text, $url])
            <a href="{{ $url }}" class="row-line flex items-center justify-between gap-3 py-3 text-sm"><span class="font-semibold">{{ $text }}</span><span class="chip chip-{{ $tone }}">{{ $tone === 'bad' ? '!' : '•' }}</span></a>
        @empty
            <p class="muted py-3 text-sm">{{ __('app.all_good') }}</p>
        @endforelse
    </section>
</div>
@endsection
