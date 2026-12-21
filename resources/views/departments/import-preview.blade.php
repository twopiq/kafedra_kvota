@extends('layouts.app')
@section('title', __('app.preview'))
@section('content')
@php $bad = collect($rows)->filter(fn ($r) => $r['errors'])->count(); $ok = count($rows) - $bad; @endphp
<a href="{{ route('departments.show', $department) }}" class="text-sm text-blue-600 hover:underline">← {{ $department->number }}. {{ $department->name }}</a>
<h1 class="mt-2 text-2xl font-bold">{{ __('app.preview') }}</h1>
<p class="mt-1 text-sm"><span class="font-semibold text-emerald-600">{{ __('app.ok_rows', ['n' => $ok]) }}</span>
    @if($bad)· <span class="font-semibold text-red-600">{{ __('app.bad_rows', ['n' => $bad]) }}</span>@endif</p>

<div class="mt-4 overflow-x-auto rounded-xl bg-white shadow dark:bg-slate-800">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-700/50">
            <tr><th class="px-4 py-3">{{ __('app.line') }}</th><th class="px-4 py-3">{{ __('app.col_name') }}</th><th class="px-4 py-3">{{ __('app.col_position') }}</th><th class="px-4 py-3">{{ __('app.col_employment') }}</th><th class="px-4 py-3">{{ __('app.col_rate') }}</th><th class="px-4 py-3">{{ __('app.problems') }}</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
            @foreach($rows as $r)
                <tr class="{{ $r['errors'] ? 'bg-red-50 dark:bg-red-900/20' : '' }}">
                    <td class="px-4 py-2 text-slate-400">{{ $r['line'] }}</td>
                    <td class="px-4 py-2 font-medium">{{ $r['data']['full_name'] }}</td>
                    <td class="px-4 py-2">{{ $r['data']['position'] ? __('app.pos.'.$r['data']['position']) : '—' }}</td>
                    <td class="px-4 py-2">{{ __('app.emp.'.$r['data']['employment']) }}</td>
                    <td class="px-4 py-2">{{ $r['data']['rate'] }}</td>
                    <td class="px-4 py-2 text-red-600">{{ implode('; ', $r['errors']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4 flex gap-2">
    <form method="POST" action="{{ route('import.confirm', $department) }}">@csrf
        <button @disabled($ok === 0) class="rounded-md bg-emerald-600 px-5 py-2 font-medium text-white hover:bg-emerald-700 disabled:opacity-50">{{ __('app.confirm_import') }}</button></form>
    <form method="POST" action="{{ route('import.cancel', $department) }}">@csrf
        <button class="rounded-md bg-slate-200 px-5 py-2 dark:bg-slate-700">{{ __('app.cancel') }}</button></form>
</div>
@endsection
