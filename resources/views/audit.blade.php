@extends('layouts.app')
@section('title', __('app.audit'))
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-bold">{{ __('app.audit') }}</h1>
    <div class="flex flex-wrap gap-1 text-sm">
        @foreach(['' => __('app.all'), 'employee' => __('app.col_name'), 'department' => __('app.department'), 'quota' => __('app.quota'), 'user' => __('app.users'), 'auth' => __('app.login'), 'import' => 'Import', 'export' => 'Export', 'snapshot' => __('app.history')] as $g => $label)
            <a href="{{ route('audit', $g ? ['guruh' => $g] : []) }}" class="rounded-md px-3 py-1 {{ ($group ?? '') === $g ? 'bg-blue-600 text-white' : 'bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700' }}">{{ $label }}</a>
        @endforeach
    </div>
</div>
<div class="overflow-x-auto rounded-xl bg-white shadow dark:bg-slate-800">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-700/50">
            <tr><th class="px-4 py-3">{{ __('app.when') }}</th><th class="px-4 py-3">{{ __('app.who') }}</th><th class="px-4 py-3">{{ __('app.action') }}</th><th class="px-4 py-3">{{ __('app.details') }}</th><th class="px-4 py-3">IP</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
            @forelse($logs as $l)
                <tr class="align-top">
                    <td class="whitespace-nowrap px-4 py-2 text-slate-500">{{ $l->created_at->format('d.m.Y H:i') }}</td>
                    <td class="px-4 py-2">{{ $l->user_label ?: '—' }}</td>
                    <td class="px-4 py-2"><code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs dark:bg-slate-700">{{ $l->action }}</code></td>
                    <td class="px-4 py-2">{{ $l->description }}
                        @if($l->changes)<details class="mt-1 text-xs text-slate-500"><summary class="cursor-pointer">±</summary><pre class="whitespace-pre-wrap">{{ json_encode($l->changes, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre></details>@endif</td>
                    <td class="px-4 py-2 text-slate-500">{{ $l->ip }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">{{ __('app.nothing_found') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
