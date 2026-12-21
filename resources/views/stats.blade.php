@extends('layouts.app')
@section('title', __('app.stats'))
@section('content')
@php
    $fmt = fn ($n) => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.') ?: '0';
    $in = 'mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900';
    $tiles = ['under' => 'border-amber-300 bg-amber-50 dark:border-amber-800 dark:bg-amber-900/20', 'full' => 'border-emerald-300 bg-emerald-50 dark:border-emerald-800 dark:bg-emerald-900/20', 'over' => 'border-red-300 bg-red-50 dark:border-red-800 dark:bg-red-900/20'];
    $isAdmin = auth()->check() && auth()->user()->isAdmin();
@endphp
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-bold">{{ __('app.stats') }}</h1>
    <div class="flex gap-2 text-sm">
        <button onclick="window.print()" class="rounded-md bg-slate-200 px-3 py-2 hover:bg-slate-300 dark:bg-slate-700">{{ __('app.print') }}</button>
        @auth<a href="{{ route('export.stats') }}" class="rounded-md bg-emerald-600 px-3 py-2 text-white hover:bg-emerald-700">Excel</a>@endauth
    </div>
</div>

<div class="mb-5 grid gap-3 sm:grid-cols-3">
    @foreach($tiles as $st => $cls)
        <a href="{{ $filter === $st ? route('stats') : route('stats', ['status' => $st]) }}" class="rounded-xl border p-4 {{ $cls }} {{ $filter === $st ? 'ring-2 ring-blue-500' : '' }}">
            <div class="text-sm text-slate-600 dark:text-slate-300">{{ __('app.st.'.$st) }}</div>
            <div class="text-3xl font-bold">{{ $counts[$st] }}</div>
        </a>
    @endforeach
</div>

<div class="overflow-x-auto rounded-xl bg-white shadow dark:bg-slate-800">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-700/50">
            <tr>
                <th rowspan="2" class="px-3 py-2 text-left">№</th>
                <th rowspan="2" class="px-3 py-2 text-left">{{ __('app.department') }}</th>
                @foreach(array_keys(\App\Services\QuotaService::MAP) as $pos)
                    <th colspan="2" class="border-l border-slate-200 px-3 py-2 text-center dark:border-slate-700">{{ __('app.pos.'.$pos) }}</th>
                @endforeach
                <th colspan="3" class="border-l border-slate-200 px-3 py-2 text-center dark:border-slate-700">{{ __('app.total') }}</th>
                <th rowspan="2" class="px-3 py-2">{{ __('app.status') }}</th>
                @if($isAdmin)<th rowspan="2"></th>@endif
            </tr>
            <tr class="text-[11px]">
                @foreach(range(1, 4) as $_)<th class="border-l border-slate-200 px-2 py-1 dark:border-slate-700">{{ __('app.quota_short') }}</th><th class="px-2 py-1">{{ __('app.occupied_short') }}</th>@endforeach
                <th class="border-l border-slate-200 px-2 py-1 dark:border-slate-700">{{ __('app.quota_short') }}</th><th class="px-2 py-1">{{ __('app.occupied_short') }}</th><th class="px-2 py-1">±</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
            @foreach($rows as $r)
                @php
                    $d = $r['department'];
                    $payload = ['url' => route('departments.quota', $d), 'name' => $d->name, 'color' => $d->color, 'quota_professor' => (float) $d->quota_professor, 'quota_dotsent' => (float) $d->quota_dotsent, 'quota_katta' => (float) $d->quota_katta, 'quota_assistent' => (float) $d->quota_assistent];
                @endphp
                <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30">
                    <td class="px-3 py-2 text-slate-400">{{ $d->number }}</td>
                    <td class="px-3 py-2 font-medium"><a href="{{ route('departments.show', $d) }}" class="hover:text-blue-600">{{ $d->name }}</a></td>
                    @foreach($r['positions'] as $p)
                        <td class="border-l border-slate-100 px-2 py-2 text-center dark:border-slate-700">{{ $fmt($p['quota']) }}</td>
                        <td class="px-2 py-2 text-center font-semibold {{ ['under' => 'text-amber-600', 'full' => 'text-emerald-600', 'over' => 'text-red-600'][$p['status']] }}">{{ $fmt($p['occupied']) }}</td>
                    @endforeach
                    <td class="border-l border-slate-100 px-2 py-2 text-center dark:border-slate-700">{{ $fmt($r['quota']) }}</td>
                    <td class="px-2 py-2 text-center">{{ $fmt($r['occupied']) }}</td>
                    <td class="px-2 py-2 text-center">{{ $r['diff'] > 0 ? '+' : '' }}{{ $fmt($r['diff']) }}</td>
                    <td class="px-3 py-2 text-center">@include('partials.quota-badge', ['status' => $r['status']])</td>
                    @if($isAdmin)
                        <td class="px-2 py-2"><button type="button" title="{{ __('app.edit') }}" data-quota="{{ json_encode($payload, JSON_UNESCAPED_UNICODE) }}" onclick="openQuota(JSON.parse(this.dataset.quota))" class="rounded p-1 hover:bg-slate-200 dark:hover:bg-slate-600">✎</button></td>
                    @endif
                </tr>
            @endforeach
        </tbody>
        <tfoot class="bg-slate-50 font-bold dark:bg-slate-700/50">
            <tr>
                <td></td><td class="px-3 py-2">{{ __('app.total') }}</td>
                @foreach($totals['positions'] as $p)
                    <td class="border-l border-slate-200 px-2 py-2 text-center dark:border-slate-700">{{ $fmt($p['quota']) }}</td><td class="px-2 py-2 text-center">{{ $fmt($p['occupied']) }}</td>
                @endforeach
                <td class="border-l border-slate-200 px-2 py-2 text-center dark:border-slate-700">{{ $fmt($totals['quota']) }}</td>
                <td class="px-2 py-2 text-center">{{ $fmt($totals['occupied']) }}</td>
                <td class="px-2 py-2 text-center">{{ $totals['diff'] > 0 ? '+' : '' }}{{ $fmt($totals['diff']) }}</td>
                <td></td>@if($isAdmin)<td></td>@endif
            </tr>
        </tfoot>
    </table>
</div>
<p class="mt-2 text-xs text-slate-500">{{ __('app.quota_note') }}</p>

@if($isAdmin)
<div id="quotaModal" class="fixed inset-0 z-40 hidden items-center justify-center bg-black/50 p-4">
    <form id="quotaForm" method="POST" class="w-full max-w-md space-y-3 rounded-xl bg-white p-5 dark:bg-slate-800">
        @csrf @method('PUT')
        <h3 class="text-lg font-bold">{{ __('app.edit_quota') }}</h3>
        <label class="block text-sm">{{ __('app.department') }}<input name="name" id="q_name" required class="{{ $in }}"></label>
        <div class="grid grid-cols-2 gap-3">
            @foreach(['quota_professor' => 'professor', 'quota_dotsent' => 'dotsent', 'quota_katta' => 'katta_oqituvchi', 'quota_assistent' => 'assistent'] as $field => $pos)
                <label class="block text-sm">{{ __('app.pos.'.$pos) }}<input type="number" step="0.01" min="0" name="{{ $field }}" id="q_{{ $field }}" required class="{{ $in }}"></label>
            @endforeach
        </div>
        <label class="block text-sm">{{ __('app.color') }}<input type="color" name="color" id="q_color" class="mt-1 h-9 w-20 rounded border border-slate-300"></label>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="closeModal('quotaModal')" class="rounded-md bg-slate-200 px-4 py-2 text-sm dark:bg-slate-700">{{ __('app.cancel') }}</button>
            <button class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">{{ __('app.save') }}</button>
        </div>
    </form>
</div>
@push('scripts')
<script>
    function openQuota(d) {
        document.getElementById('quotaForm').action = d.url;
        for (const k of ['name','color','quota_professor','quota_dotsent','quota_katta','quota_assistent']) {
            document.getElementById('q_' + k).value = d[k];
        }
        openModal('quotaModal');
    }
</script>
@endpush
@endif
@endsection
