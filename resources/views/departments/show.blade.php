@extends('layouts.app')
@section('title', $department->name)
@section('content')
@php
    $in = 'rounded-md border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900';
    $positions = \App\Models\Employee::POSITIONS;
    $employments = \App\Models\Employee::EMPLOYMENTS;
    $fmt = fn ($n) => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.') ?: '0';
@endphp

<a href="{{ route('home') }}" class="text-sm text-blue-600 hover:underline">← {{ __('app.departments') }}</a>

<div class="mt-2 overflow-hidden rounded-xl bg-white shadow dark:bg-slate-800">
    <div class="h-40 overflow-hidden sm:h-52">@include('partials.dept-cover', ['department' => $department])</div>
    <div class="flex flex-wrap items-center justify-between gap-3 p-4">
        <div>
            <h1 class="text-2xl font-bold">{{ $department->number }}. {{ $department->name }}</h1>
            <p class="text-sm text-slate-500">{{ __('app.staff_count', ['n' => $employees->total()]) }}</p>
        </div>
        <div class="flex flex-wrap gap-2 text-sm">
            <a href="{{ route('departments.print', ['department' => $department] + request()->query()) }}" target="_blank" class="rounded-md bg-slate-200 px-3 py-2 hover:bg-slate-300 dark:bg-slate-700 dark:hover:bg-slate-600">{{ __('app.print') }}</a>
            @auth
                <a href="{{ route('export.department', $department) }}" class="rounded-md bg-emerald-600 px-3 py-2 text-white hover:bg-emerald-700">Excel</a>
            @endauth
            @if($canManage)
                <button type="button" onclick="openEmployee()" class="rounded-md bg-blue-600 px-3 py-2 text-white hover:bg-blue-700">+ {{ __('app.add_employee') }}</button>
                <button type="button" onclick="openModal('importModal')" class="rounded-md bg-indigo-600 px-3 py-2 text-white hover:bg-indigo-700">{{ __('app.import') }}</button>
                <button type="button" onclick="openModal('imageModal')" class="rounded-md bg-slate-200 px-3 py-2 hover:bg-slate-300 dark:bg-slate-700 dark:hover:bg-slate-600">{{ __('app.image') }}</button>
                <a href="{{ $archive ? route('departments.show', $department) : route('departments.show', ['department' => $department, 'arxiv' => 1]) }}" class="rounded-md bg-slate-200 px-3 py-2 hover:bg-slate-300 dark:bg-slate-700 dark:hover:bg-slate-600">{{ $archive ? __('app.show_active') : __('app.archive') }}</a>
                @if($pendingRequest)
                    <span class="rounded-md bg-amber-100 px-3 py-2 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">{{ __('app.pending_request') }}</span>
                @else
                    <button type="button" onclick="openModal('requestModal')" class="rounded-md bg-amber-500 px-3 py-2 text-white hover:bg-amber-600">{{ __('app.request_change') }}</button>
                @endif
            @endif
        </div>
    </div>
</div>

{{-- Kvota paneli --}}
<section class="mt-5 rounded-xl bg-white p-4 shadow dark:bg-slate-800">
    <div class="mb-3 flex items-center justify-between">
        <h2 class="font-semibold">{{ __('app.quota_control') }}</h2>
        @include('partials.quota-badge', ['status' => $quota['status']])
    </div>
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        @foreach($quota['positions'] as $pos => $p)
            <div class="rounded-lg border border-slate-200 p-3 dark:border-slate-700">
                <div class="text-xs text-slate-500">{{ __('app.pos.'.$pos) }}</div>
                <div class="my-1 text-lg font-bold">{{ $fmt($p['occupied']) }} <span class="text-sm font-normal text-slate-500">/ {{ $fmt($p['quota']) }}</span></div>
                @include('partials.quota-badge', ['status' => $p['status']])
            </div>
        @endforeach
        <div class="rounded-lg border border-blue-300 bg-blue-50 p-3 dark:border-blue-800 dark:bg-blue-900/20">
            <div class="text-xs text-slate-500">{{ __('app.total') }}</div>
            <div class="my-1 text-lg font-bold">{{ $fmt($quota['occupied']) }} <span class="text-sm font-normal text-slate-500">/ {{ $fmt($quota['quota']) }}</span></div>
        </div>
    </div>
    <p class="mt-2 text-xs text-slate-500">{{ __('app.quota_note') }}</p>
</section>

{{-- Filtr --}}
<form method="GET" class="mt-5 flex flex-wrap gap-2">
    <input name="q" value="{{ request('q') }}" placeholder="{{ __('app.search_staff') }}" class="{{ $in }} w-64">
    <select name="position" class="{{ $in }}">
        <option value="">{{ __('app.all_positions') }}</option>
        @foreach($positions as $p)<option value="{{ $p }}" @selected(request('position') === $p)>{{ __('app.pos.'.$p) }}</option>@endforeach
    </select>
    <select name="employment" class="{{ $in }}">
        <option value="">{{ __('app.all_employments') }}</option>
        @foreach($employments as $e)<option value="{{ $e }}" @selected(request('employment') === $e)>{{ __('app.emp.'.$e) }}</option>@endforeach
    </select>
    <button class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">{{ __('app.filter') }}</button>
    @if(request()->hasAny(['q','position','employment']))<a href="{{ route('departments.show', $department) }}" class="px-2 py-2 text-sm text-slate-500 hover:underline">{{ __('app.reset') }}</a>@endif
</form>

{{-- Xodimlar jadvali --}}
<div class="mt-3 overflow-x-auto rounded-xl bg-white shadow dark:bg-slate-800">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-700/50">
            <tr>
                <th class="px-4 py-3">№</th>
                <th class="px-4 py-3">{{ __('app.col_name') }}</th>
                <th class="px-4 py-3">{{ __('app.col_position') }}</th>
                <th class="px-4 py-3">{{ __('app.col_employment') }}</th>
                @auth<th class="px-4 py-3">{{ __('app.col_rate') }}</th>@endauth
                <th class="px-4 py-3">{{ __('app.col_degree') }}</th>
                @auth<th class="px-4 py-3">{{ __('app.col_phone') }}</th>@endauth
                @if($canManage)<th class="px-4 py-3"></th>@endif
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
            @forelse($employees as $i => $e)
                @php
                    $payload = ['id' => $e->id, 'full_name' => $e->full_name, 'position' => $e->position, 'employment' => $e->employment, 'rate' => $e->rate, 'degree' => $e->degree, 'phone' => $e->phone, 'email' => $e->email, 'notes' => $e->notes, 'is_active' => $e->is_active, 'is_public' => $e->is_public];
                @endphp
                <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30">
                    <td class="px-4 py-3 text-slate-400">{{ $employees->firstItem() + $i }}</td>
                    <td class="px-4 py-3 font-medium">{{ $e->full_name }}
                        @if(! $e->is_active)<span class="ml-1 rounded bg-slate-200 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-slate-600 dark:text-slate-200">{{ __('app.inactive') }}</span>@endif
                        @if(! $e->is_public)<span class="ml-1 rounded bg-slate-200 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-slate-600 dark:text-slate-200">{{ __('app.hidden_public') }}</span>@endif
                        @auth @if($e->email)<div class="text-xs font-normal text-slate-500">{{ $e->email }}</div>@endif @endauth</td>
                    <td class="px-4 py-3">{{ __('app.pos.'.$e->position) }}</td>
                    <td class="px-4 py-3">{{ __('app.emp.'.$e->employment) }}</td>
                    @auth<td class="px-4 py-3">{{ $fmt($e->rate) }}</td>@endauth
                    <td class="px-4 py-3">{{ $e->degree ?: '—' }}</td>
                    @auth<td class="px-4 py-3">{{ $e->phone ?: '—' }}</td>@endauth
                    @if($canManage)
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            @if($archive)
                                <form method="POST" action="{{ route('employees.restore', $e->id) }}" class="inline">@csrf<button class="inline-block min-h-6 px-1 text-emerald-600 hover:underline">{{ __('app.restore') }}</button></form>
                            @else
                            <button type="button" class="inline-block min-h-6 px-1 text-blue-600 hover:underline" data-employee="{{ json_encode($payload, JSON_UNESCAPED_UNICODE) }}" onclick="openEmployee(JSON.parse(this.dataset.employee))">{{ __('app.edit') }}</button>
                            <form method="POST" action="{{ route('employees.destroy', $e) }}" class="ml-2 inline" onsubmit="return confirm('{{ __('app.confirm_delete') }}')">@csrf @method('DELETE')
                                <button class="inline-block min-h-6 px-1 text-red-600 hover:underline">{{ __('app.archive') }}</button>
                            </form>
                            @endif
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">{{ __('app.nothing_found') }}@guest<div class="mt-1 text-xs">{{ __('app.contact_login') }}</div>@endguest</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $employees->links() }}</div>

@if($canManage)
    {{-- Xodim modali --}}
    <div id="empModal" class="fixed inset-0 z-40 hidden items-center justify-center bg-black/50 p-4">
        <form id="empForm" method="POST" class="max-h-full w-full max-w-lg space-y-3 overflow-y-auto rounded-xl bg-white p-5 dark:bg-slate-800">
            @csrf
            <input type="hidden" name="_method" id="empMethod" value="POST">
            <h3 id="empTitle" class="text-lg font-bold"></h3>
            <label class="block text-sm">{{ __('app.col_name') }} *<input name="full_name" id="f_full_name" required class="{{ $in }} mt-1 w-full"></label>
            <div class="grid grid-cols-2 gap-3">
                <label class="block text-sm">{{ __('app.col_position') }} *
                    <select name="position" id="f_position" class="{{ $in }} mt-1 w-full">@foreach($positions as $p)<option value="{{ $p }}">{{ __('app.pos.'.$p) }}</option>@endforeach</select></label>
                <label class="block text-sm">{{ __('app.col_employment') }} *
                    <select name="employment" id="f_employment" class="{{ $in }} mt-1 w-full">@foreach($employments as $p)<option value="{{ $p }}">{{ __('app.emp.'.$p) }}</option>@endforeach</select></label>
                <label class="block text-sm">{{ __('app.col_rate') }} *<input type="number" step="0.05" min="0" max="2" name="rate" id="f_rate" required class="{{ $in }} mt-1 w-full"></label>
                <label class="block text-sm">{{ __('app.col_degree') }}<input name="degree" id="f_degree" class="{{ $in }} mt-1 w-full"></label>
                <label class="block text-sm">{{ __('app.col_phone') }}<input name="phone" id="f_phone" class="{{ $in }} mt-1 w-full"></label>
                <label class="block text-sm">{{ __('app.col_email') }}<input type="email" name="email" id="f_email" class="{{ $in }} mt-1 w-full"></label>
            </div>
            <p id="freeHint" class="text-xs text-slate-500"></p>
            <label class="flex items-start gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" id="f_is_active" value="1" class="mt-1"> <span>{{ __('app.show_active') }} <span class="block text-xs text-slate-500">{{ __('app.inactive_hint') }}</span></span></label>
            <label class="flex items-start gap-2 text-sm"><input type="hidden" name="is_public" value="0"><input type="checkbox" name="is_public" id="f_is_public" value="1" class="mt-1"> <span>{{ __('app.public_hint') }}</span></label>
            <label class="block text-sm">{{ __('app.notes') }}<textarea name="notes" id="f_notes" rows="2" class="{{ $in }} mt-1 w-full"></textarea></label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('empModal')" class="rounded-md bg-slate-200 px-4 py-2 text-sm dark:bg-slate-700">{{ __('app.cancel') }}</button>
                <button class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">{{ __('app.save') }}</button>
            </div>
        </form>
    </div>

    {{-- Import modali --}}
    <div id="importModal" class="fixed inset-0 z-40 hidden items-center justify-center bg-black/50 p-4">
        <form method="POST" action="{{ route('import', $department) }}" enctype="multipart/form-data" class="w-full max-w-md space-y-3 rounded-xl bg-white p-5 dark:bg-slate-800">
            @csrf
            <h3 class="text-lg font-bold">{{ __('app.import') }} (.xlsx)</h3>
            <p class="text-sm text-slate-500">{{ __('app.import_hint') }} <a class="text-blue-600 underline" href="{{ route('import.template', $department) }}">{{ __('app.template') }}</a></p>
            <input type="file" name="file" accept=".xlsx,.xls" required class="w-full text-sm">
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('importModal')" class="rounded-md bg-slate-200 px-4 py-2 text-sm dark:bg-slate-700">{{ __('app.cancel') }}</button>
                <button class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">{{ __('app.import') }}</button>
            </div>
        </form>
    </div>

    {{-- Kvota so'rovi --}}
    <div id="requestModal" class="fixed inset-0 z-40 hidden items-center justify-center bg-black/50 p-4">
        <form method="POST" action="{{ route('requests.store', $department) }}" class="w-full max-w-md space-y-3 rounded-xl bg-white p-5 dark:bg-slate-800">
            @csrf
            <h3 class="text-lg font-bold">{{ __('app.request_change') }}</h3>
            <div class="grid grid-cols-2 gap-3">
                @foreach(['quota_professor' => 'professor', 'quota_dotsent' => 'dotsent', 'quota_katta' => 'katta_oqituvchi', 'quota_assistent' => 'assistent'] as $field => $pos)
                    <label class="block text-sm">{{ __('app.pos.'.$pos) }}<input type="number" step="0.25" min="0" name="{{ $field }}" value="{{ (float) $department->{$field} }}" required class="{{ $in }} mt-1 w-full"></label>
                @endforeach
            </div>
            <label class="block text-sm">{{ __('app.reason') }} *<textarea name="reason" rows="3" required minlength="5" class="{{ $in }} mt-1 w-full"></textarea></label>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('requestModal')" class="rounded-md bg-slate-200 px-4 py-2 text-sm dark:bg-slate-700">{{ __('app.cancel') }}</button>
                <button class="rounded-md bg-amber-500 px-4 py-2 text-sm font-medium text-white hover:bg-amber-600">{{ __('app.send') }}</button>
            </div>
        </form>
    </div>

    {{-- Rasm modali --}}
    <div id="imageModal" class="fixed inset-0 z-40 hidden items-center justify-center bg-black/50 p-4">
        <div class="w-full max-w-md space-y-3 rounded-xl bg-white p-5 dark:bg-slate-800">
            <h3 class="text-lg font-bold">{{ __('app.image') }}</h3>
            <p class="text-sm text-slate-500">{{ __('app.image_hint') }}</p>
            <form method="POST" action="{{ route('departments.image', $department) }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <input type="file" name="image" accept="image/*" required class="w-full text-sm">
                <button class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">{{ __('app.upload') }}</button>
            </form>
            @if($department->image)
                <form method="POST" action="{{ route('departments.image', $department) }}">@csrf<input type="hidden" name="remove" value="1">
                    <button class="text-sm text-red-600 hover:underline">{{ __('app.remove_image') }}</button></form>
            @endif
            <div class="text-right"><button type="button" onclick="closeModal('imageModal')" class="rounded-md bg-slate-200 px-4 py-2 text-sm dark:bg-slate-700">{{ __('app.close') }}</button></div>
        </div>
    </div>

    @php $freeByPos = collect($quota['positions'])->map(fn ($p) => rtrim(rtrim(number_format($p['diff'], 2, '.', ''), '0'), '.') ?: '0')->all(); @endphp
    @push('scripts')
    <script>
        const empStore = @json(route('employees.store', $department));
        const empUpdate = @json(route('employees.update', ['employee' => '__ID__']));
        const empTitles = @json(['add' => __('app.add_employee'), 'edit' => __('app.edit')]);
        function openEmployee(e) {
            const f = document.getElementById('empForm');
            f.action = e ? empUpdate.replace('__ID__', e.id) : empStore;
            document.getElementById('empMethod').value = e ? 'PUT' : 'POST';
            document.getElementById('empTitle').textContent = e ? empTitles.edit : empTitles.add;
            const d = e || {full_name: '', position: 'dotsent', employment: 'asosiy', rate: 1, degree: '', phone: '', email: '', notes: '', is_active: true, is_public: true};
            for (const k of ['full_name','position','employment','rate','degree','phone','email','notes']) {
                document.getElementById('f_' + k).value = d[k] ?? '';
            }
            document.getElementById('f_is_active').checked = !!d.is_active;
            document.getElementById('f_is_public').checked = !!d.is_public;
            freeHint();
            openModal('empModal');
        }
        const freeByPos = @json($freeByPos);
        const freeText = @json(__('app.free_hint'));
        function freeHint() {
            const p = document.getElementById('f_position').value;
            const el = document.getElementById('freeHint');
            el.textContent = (p in freeByPos) ? freeText.replace(':n', freeByPos[p]) : '';
        }
        document.getElementById('f_position').addEventListener('change', freeHint);
    </script>
    @endpush
@endif
@endsection
