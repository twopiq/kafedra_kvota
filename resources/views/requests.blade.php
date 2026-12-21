@extends('layouts.app')
@section('title', __('app.requests'))
@section('content')
@php
    $names = ['quota_professor' => 'professor', 'quota_dotsent' => 'dotsent', 'quota_katta' => 'katta_oqituvchi', 'quota_assistent' => 'assistent'];
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.') ?: '0';
    $in = 'rounded-md border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900';
@endphp
<h1 class="mb-4 text-2xl font-bold">{{ __('app.requests') }}</h1>

<h2 class="mb-2 font-semibold">{{ __('app.pending') }}</h2>
<div class="space-y-3">
    @forelse($pending as $r)
        <div class="rounded-xl bg-white p-4 shadow dark:bg-slate-800">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <a href="{{ route('departments.show', $r->department) }}" class="font-semibold hover:text-blue-600">{{ $r->department->number }}. {{ $r->department->name }}</a>
                <span class="text-xs text-slate-500">{{ $r->user?->name }} · {{ $r->created_at->format('d.m.Y H:i') }}</span>
            </div>
            <div class="mt-2 grid gap-2 text-sm sm:grid-cols-4">
                @foreach($names as $f => $pos)
                    <div class="rounded border border-slate-200 p-2 dark:border-slate-700">{{ __('app.pos.'.$pos) }}:
                        <span class="text-slate-500">{{ $fmt($r->department->{$f}) }}</span> → <b>{{ $fmt($r->payload[$f]) }}</b></div>
                @endforeach
            </div>
            <p class="mt-2 text-sm"><span class="text-slate-500">{{ __('app.reason') }}:</span> {{ $r->reason }}</p>
            <form method="POST" action="{{ route('requests.decide', $r) }}" class="mt-3 flex flex-wrap gap-2">@csrf
                <input name="note" placeholder="{{ __('app.note') }}" class="{{ $in }} w-64">
                <button name="decision" value="approve" class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">{{ __('app.approve') }}</button>
                <button name="decision" value="reject" class="rounded-md bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700">{{ __('app.reject') }}</button>
            </form>
        </div>
    @empty
        <p class="rounded-xl bg-white p-6 text-center text-slate-500 dark:bg-slate-800">{{ __('app.no_requests') }}</p>
    @endforelse
</div>

@if($done->isNotEmpty())
    <h2 class="mb-2 mt-8 font-semibold">{{ __('app.decided') }}</h2>
    <div class="overflow-x-auto rounded-xl bg-white shadow dark:bg-slate-800">
        <table class="w-full text-sm"><tbody class="divide-y divide-slate-100 dark:divide-slate-700">
            @foreach($done as $r)
                <tr><td class="px-4 py-2">{{ $r->department->number }}. {{ $r->department->name }}</td>
                    <td class="px-4 py-2 {{ $r->status === 'approved' ? 'text-emerald-600' : 'text-red-600' }}">{{ __('app.'.$r->status) }}</td>
                    <td class="px-4 py-2 text-slate-500">{{ $r->reason }}</td><td class="px-4 py-2 text-slate-500">{{ $r->decision_note }}</td>
                    <td class="whitespace-nowrap px-4 py-2 text-slate-500">{{ $r->decided_at?->format('d.m.Y') }}</td></tr>
            @endforeach
        </tbody></table>
    </div>
@endif
@endsection
