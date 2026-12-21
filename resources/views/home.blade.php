@extends('layouts.app')
@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-bold">{{ __('app.departments') }}</h1>
    <form method="GET" class="flex gap-2">
        <input name="q" value="{{ $q }}" placeholder="{{ __('app.search_ph') }}" class="w-72 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-800">
        <select name="status" onchange="this.form.submit()" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-800">
            <option value="">{{ __('app.status_filter') }}: {{ __('app.all') }}</option>
            @foreach(['under', 'full', 'over'] as $st)<option value="{{ $st }}" @selected(request('status') === $st)>{{ __('app.st.'.$st) }}</option>@endforeach
        </select>
        <button class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">{{ __('app.search') }}</button>
    </form>
</div>

@if($rows->isEmpty())
    <p class="rounded-md bg-white p-6 text-center text-slate-500 dark:bg-slate-800">{{ __('app.nothing_found') }}</p>
@endif

<div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
    @foreach($rows as $r)
        @php $d = $r['department']; @endphp
        <a href="{{ route('departments.show', $d) }}" class="group overflow-hidden rounded-xl bg-white shadow transition hover:-translate-y-0.5 hover:shadow-lg dark:bg-slate-800">
            <div class="h-32 overflow-hidden">@include('partials.dept-cover', ['department' => $d])</div>
            <div class="space-y-2 p-4">
                <div class="flex items-start justify-between gap-2">
                    <h2 class="font-semibold leading-snug group-hover:text-blue-600">{{ $d->number }}. {{ $d->name }}</h2>
                    @include('partials.quota-badge', ['status' => $r['status']])
                </div>
                <div class="flex justify-between text-sm text-slate-500 dark:text-slate-400">
                    <span>{{ __('app.staff_count', ['n' => $counts[$d->id] ?? 0]) }}</span>
                    <span>{{ __('app.quota') }}: {{ rtrim(rtrim(number_format($r['occupied'], 2, '.', ''), '0'), '.') ?: '0' }} / {{ rtrim(rtrim(number_format($r['quota'], 2, '.', ''), '0'), '.') ?: '0' }}</span>
                </div>
            </div>
        </a>
    @endforeach
</div>
@endsection
