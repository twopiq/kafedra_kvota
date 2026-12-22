@extends('layouts.admin')
@section('title', __('app.backups'))
@section('subtitle', __('app.backups_sub'))
@section('actions')
    <form method="POST" action="{{ route('backups.store') }}">@csrf<button class="btn btn-primary"><x-icon name="database" /> {{ __('app.backup_now') }}</button></form>
    <a href="{{ route('export.backup') }}" class="btn"><x-icon name="download" /> {{ __('app.excel_backup') }}</a>
@endsection
@section('content')
<div class="grid gap-4 sm:grid-cols-3">
    <div class="card card-pad"><div class="muted text-sm font-semibold">{{ __('app.last_copy') }}</div><div class="mt-1 text-2xl font-semibold">{{ $last ? $last->created_at->format('d.m.Y H:i') : '—' }}</div><div class="mt-1 text-xs font-semibold" style="color:var(--ok)">{{ $last ? number_format($last->size / 1024, 0).' KB' : '' }}</div></div>
    <div class="card card-pad"><div class="muted text-sm font-semibold">{{ __('app.next_copy') }}</div><div class="mt-1 text-2xl font-semibold">{{ __('app.within_24h') }}</div><div class="mt-1 text-xs font-semibold" style="color:var(--brand)">{{ __('app.auto_on_visit') }}</div></div>
    <div class="card card-pad"><div class="muted text-sm font-semibold">{{ __('app.kept_for') }}</div><div class="mt-1 text-2xl font-semibold">{{ $days }} {{ __('app.days') }}</div><div class="mt-1 text-xs font-semibold" style="color:var(--brand)">{{ $count }} · {{ $totalMb }} MB</div></div>
</div>

<div class="card tbl-wrap mt-5 overflow-hidden">
    <table class="tbl">
        <thead><tr><th>{{ __('app.when') }}</th><th>{{ __('app.type') }}</th><th>{{ __('app.method') }}</th><th>{{ __('app.size') }}</th><th>{{ __('app.status') }}</th><th>{{ __('app.actions') }}</th></tr></thead>
        <tbody>
            @forelse($list as $b)
                <tr>
                    <td class="whitespace-nowrap font-semibold">{{ $b->created_at->format('d.m.Y H:i') }}</td>
                    <td>{{ __('app.backup_kind') }}@if($b->note)<div class="muted text-xs">{{ $b->note }}</div>@endif</td>
                    <td>{{ $b->method === 'auto' ? __('app.automatic') : __('app.manual') }}@if($b->user)<div class="muted text-xs">{{ $b->user->name }}</div>@endif</td>
                    <td>{{ $b->status === 'ok' ? ($b->size >= 1048576 ? round($b->size / 1048576, 1).' MB' : round($b->size / 1024).' KB') : '—' }}</td>
                    <td><span class="chip {{ $b->status === 'ok' ? 'chip-ok' : 'chip-bad' }}">{{ $b->status === 'ok' ? __('app.ready') : __('app.error') }}</span></td>
                    <td class="whitespace-nowrap">
                        @if($b->status === 'ok')
                            <a href="{{ route('backups.download', $b) }}" class="btn btn-soft btn-sm"><x-icon name="download" size="16" /> {{ __('app.download') }}</a>
                            <button type="button" class="btn btn-sm" onclick="document.getElementById('restoreForm').action='{{ route('backups.restore', $b) }}'; document.getElementById('restoreWhen').textContent='{{ $b->created_at->format('d.m.Y H:i') }}'; openModal('restoreModal')"><x-icon name="refresh" size="16" /> {{ __('app.restore') }}</button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-10 text-center muted">{{ __('app.none_yet') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
    <section class="card card-pad">
        <h2 class="h2 mb-3">{{ __('app.schedule_save') }}</h2>
        <form method="POST" action="{{ route('backups.settings') }}" class="space-y-3">@csrf @method('PUT')
            <div><label class="label">{{ __('app.frequency') }}</label><input class="input" value="{{ __('app.daily_auto') }}" disabled></div>
            <div><label class="label" for="days">{{ __('app.keep_days') }}</label><input id="days" type="number" min="1" max="365" name="backup_retention_days" value="{{ $days }}" class="input"></div>
            <p class="field-hint">{{ __('app.backup_info') }}</p>
            <button class="btn btn-primary w-full"><x-icon name="check" /> {{ __('app.save') }}</button>
        </form>
    </section>
    <section class="card card-pad" style="background:var(--tint)">
        <h2 class="h2 mb-3">{{ __('app.restore_order') }}</h2>
        @foreach([__('app.rs1'), __('app.rs2'), __('app.rs3'), __('app.rs4')] as $i => $t)
            <div class="flex items-center gap-3 py-2 text-sm font-semibold"><span class="step">{{ $i + 1 }}</span>{{ $t }}</div>
        @endforeach
        <p class="field-hint mt-2">{{ __('app.external_backup') }}</p>
    </section>
</div>

<div id="restoreModal" class="modal">
    <form id="restoreForm" method="POST" class="card space-y-3">@csrf
        <h3 class="h2">{{ __('app.restore') }}: <span id="restoreWhen"></span></h3>
        <p class="alert alert-warn">{{ __('app.restore_warn') }}</p>
        <div><label class="label">{{ __('app.confirm_admin_password') }}</label><input type="password" name="password" required autocomplete="current-password" class="input"></div>
        <div class="flex justify-end gap-2"><button type="button" class="btn" onclick="closeModal('restoreModal')">{{ __('app.cancel') }}</button><button class="btn btn-coral">{{ __('app.restore') }}</button></div>
    </form>
</div>
@endsection
