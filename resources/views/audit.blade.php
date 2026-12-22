@extends('layouts.admin')
@section('title', __('app.audit'))
@section('subtitle', __('app.audit_sub'))
@section('content')
@php
    $groups = ['' => __('app.all'), 'employee' => __('app.col_name'), 'department' => __('app.department'), 'quota' => __('app.quota'), 'auth' => __('app.login'), 'import' => 'Import', 'export' => 'Export', 'backup' => __('app.backups'), 'user' => __('app.users'), 'settings' => __('app.settings')];
    $tone = fn ($a) => str_contains($a, 'failed') || str_contains($a, 'locked') ? 'chip-bad' : (str_starts_with($a, 'import') || str_contains($a, 'quota') ? 'chip-warn' : 'chip-ok');
@endphp
<form method="GET" class="relative mb-4 max-w-md">
    @if($group)<input type="hidden" name="guruh" value="{{ $group }}">@endif
    <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 muted"><x-icon name="search" size="16" /></span>
    <input name="q" value="{{ $q }}" placeholder="{{ __('app.audit_search') }}" class="input" style="padding-left:40px">
</form>
<div class="mb-4 flex flex-wrap gap-2">
    @foreach($groups as $g => $label)<a href="{{ route('audit', array_filter(['guruh' => $g, 'q' => $q])) }}" class="pill {{ ($group ?? '') === $g ? 'on' : '' }}">{{ $label }}</a>@endforeach
</div>
<div class="card tbl-wrap overflow-hidden">
    <table class="tbl">
        <thead><tr><th>{{ __('app.when') }}</th><th>{{ __('app.who') }}</th><th>{{ __('app.action') }}</th><th>{{ __('app.details') }}</th><th>IP</th></tr></thead>
        <tbody>
            @forelse($logs as $l)
                <tr class="align-top">
                    <td class="whitespace-nowrap">{{ $l->created_at->format('d.m H:i') }}</td>
                    <td class="font-semibold">{{ $l->user_label ?: '—' }}</td>
                    <td><span class="chip {{ $tone($l->action) }}">{{ $l->action }}</span></td>
                    <td>{{ $l->description }}
                        @if($l->changes)<details class="muted mt-1 text-xs"><summary class="cursor-pointer">±</summary><pre class="whitespace-pre-wrap">{{ json_encode($l->changes, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre></details>@endif</td>
                    <td class="muted">{{ $l->ip }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-10 text-center muted">{{ __('app.nothing_found') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
