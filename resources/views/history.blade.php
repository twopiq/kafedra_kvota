@extends('layouts.app')
@section('title', __('app.history'))
@section('content')
@php
    $fmt = fn ($n) => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.') ?: '0';
    $in = 'rounded-md border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900';
@endphp
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-bold">{{ __('app.history') }}</h1>
    @if(auth()->user()->isAdmin())
        <form method="POST" action="{{ route('history.store') }}" class="flex gap-2">@csrf
            <input name="label" required maxlength="100" placeholder="{{ __('app.snapshot_label') }}" class="{{ $in }} w-72">
            <button class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">{{ __('app.snapshot') }}</button>
        </form>
    @endif
</div>

@if($snapshots->isEmpty())
    <p class="rounded-xl bg-white p-6 text-center text-slate-500 dark:bg-slate-800">{{ __('app.no_snapshots') }}</p>
@else
    <div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
        <span>{{ __('app.compare_with') }}</span>
        @foreach($snapshots as $s)
            <a href="{{ route('history', ['a' => $s->id]) }}" class="rounded-md px-3 py-1 {{ $base && $base->id === $s->id ? 'bg-blue-600 text-white' : 'bg-white hover:bg-slate-100 dark:bg-slate-800' }}">{{ $s->label }} · {{ $s->created_at->format('d.m.Y') }}</a>
        @endforeach
        @if(auth()->user()->isAdmin() && $base)
            <form method="POST" action="{{ route('history.destroy', $base) }}" onsubmit="return confirm('{{ __('app.confirm_delete') }}')">@csrf @method('DELETE')<button class="text-red-600 hover:underline">{{ __('app.delete') }}</button></form>
        @endif
    </div>
    <div class="overflow-x-auto rounded-xl bg-white shadow dark:bg-slate-800">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-700/50">
                <tr><th rowspan="2" class="px-3 py-2 text-left">№</th><th rowspan="2" class="px-3 py-2 text-left">{{ __('app.department') }}</th>
                    <th colspan="2" class="border-l px-3 py-2 dark:border-slate-700">{{ __('app.quota') }}</th><th colspan="2" class="border-l px-3 py-2 dark:border-slate-700">{{ __('app.occupied') }}</th></tr>
                <tr class="text-[11px]"><th class="border-l px-2 py-1 dark:border-slate-700">{{ __('app.then') }}</th><th class="px-2 py-1">{{ __('app.now') }} (±)</th><th class="border-l px-2 py-1 dark:border-slate-700">{{ __('app.then') }}</th><th class="px-2 py-1">{{ __('app.now') }} (±)</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                @foreach($now as $num => $n)
                    @php $t = $then[$num] ?? null; $dq = $t ? $n['quota'] - $t['quota'] : null; $do = $t ? $n['occupied'] - $t['occupied'] : null; @endphp
                    <tr>
                        <td class="px-3 py-2 text-slate-400">{{ $num }}</td><td class="px-3 py-2 font-medium">{{ $n['name'] }}</td>
                        <td class="border-l px-2 py-2 text-center dark:border-slate-700">{{ $t ? $fmt($t['quota']) : '—' }}</td>
                        <td class="px-2 py-2 text-center">{{ $fmt($n['quota']) }} @if($dq)<span class="{{ $dq > 0 ? 'text-emerald-600' : 'text-red-600' }}">({{ $dq > 0 ? '+' : '' }}{{ $fmt($dq) }})</span>@endif</td>
                        <td class="border-l px-2 py-2 text-center dark:border-slate-700">{{ $t ? $fmt($t['occupied']) : '—' }}</td>
                        <td class="px-2 py-2 text-center">{{ $fmt($n['occupied']) }} @if($do)<span class="{{ $do > 0 ? 'text-emerald-600' : 'text-red-600' }}">({{ $do > 0 ? '+' : '' }}{{ $fmt($do) }})</span>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
