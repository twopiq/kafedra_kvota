@extends('layouts.app')
@section('title', __('app.preview'))
@section('content')
@php $bad = collect($rows)->filter(fn ($r) => $r['errors'])->count(); $ok = count($rows) - $bad; @endphp
<a href="{{ route('departments.show', $department) }}" class="btn btn-sm mb-4"><x-icon name="left" size="16" /> {{ $department->number }}. {{ $department->name }}</a>
<h1 class="h1">{{ __('app.preview') }}</h1>
<div class="mt-3 flex flex-wrap gap-2">
    <span class="chip chip-ok">{{ __('app.ok_rows', ['n' => $ok]) }}</span>
    @if($bad)<span class="chip chip-bad">{{ __('app.bad_rows', ['n' => $bad]) }}</span>@endif
</div>
<div class="card tbl-wrap mt-4 overflow-hidden">
    <table class="tbl">
        <thead><tr><th>{{ __('app.line') }}</th><th>{{ __('app.col_name') }}</th><th>{{ __('app.col_position') }}</th><th>{{ __('app.col_employment') }}</th><th>{{ __('app.col_rate') }}</th><th>{{ __('app.problems') }}</th></tr></thead>
        <tbody>
            @foreach($rows as $r)
                <tr style="{{ $r['errors'] ? 'background:var(--bad-bg)' : '' }}">
                    <td class="muted">{{ $r['line'] }}</td>
                    <td class="font-semibold">{{ $r['data']['full_name'] }}</td>
                    <td>{{ $r['data']['position'] ? __('app.pos.'.$r['data']['position']) : '—' }}</td>
                    <td>{{ __('app.emp.'.$r['data']['employment']) }}</td>
                    <td>{{ $r['data']['rate'] }}</td>
                    <td style="color:var(--bad)">{{ implode('; ', $r['errors']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4 flex gap-2">
    <form method="POST" action="{{ route('import.confirm', $department) }}">@csrf<button @disabled($ok === 0) class="btn btn-primary disabled:opacity-50"><x-icon name="check" /> {{ __('app.confirm_import') }}</button></form>
    <form method="POST" action="{{ route('import.cancel', $department) }}">@csrf<button class="btn">{{ __('app.cancel') }}</button></form>
</div>
@endsection
