@extends('layouts.app')
@section('title', $department->name)
@section('content')
@php
    $positions = \App\Models\Employee::POSITIONS;
    $employments = \App\Models\Employee::EMPLOYMENTS;
    $diffTotal = $quota['diff'];
@endphp

<nav class="crumbs no-print mb-3"><a href="{{ route('home') }}">{{ __('app.departments') }}</a><span>/</span><span class="cur">{{ $department->number }}-{{ __('app.kafedra_word') }}</span></nav>

<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex min-w-0 items-start gap-4">
        @if($department->image)<div class="hidden h-16 w-16 flex-none overflow-hidden rounded-md sm:block" style="border:1px solid var(--line)">@include('partials.dept-cover', ['department' => $department])</div>@endif
        <div class="min-w-0">
            <h1 class="h1">{{ $department->name }}</h1>
            <p class="muted mt-1 text-sm">{{ $department->number }}-{{ __('app.kafedra_word') }} · {{ __('app.staff_count', ['n' => $employees->total()]) }}</p>
        </div>
    </div>
    <div class="no-print flex flex-wrap items-center gap-2">
        @if($canManage && ! $archive)<button type="button" onclick="openEmployee()" class="btn btn-primary"><x-icon name="plus" size="16" /> {{ __('app.add_employee') }}</button>@endif
        @if($canManage)<button type="button" onclick="openModal('importModal')" class="btn"><x-icon name="upload" size="16" /> {{ __('app.import') }}</button>@endif
        @auth<a href="{{ route('export.department', $department) }}" class="btn"><x-icon name="download" size="16" /> Excel</a>@endauth
        <details class="relative">
            <summary class="btn icon-btn" style="width:40px;list-style:none;cursor:pointer" aria-label="{{ __('app.actions') }}"><x-icon name="menu" size="16" /></summary>
            <div class="card absolute right-0 z-20 mt-1 flex w-60 flex-col p-1 text-sm" style="box-shadow:0 8px 24px rgba(16,24,40,.12)">
                <a href="{{ route('departments.print', ['department' => $department] + request()->query()) }}" target="_blank" class="btn btn-link justify-start" style="color:var(--text)"><x-icon name="printer" size="16" /> {{ __('app.print') }}</a>
                @if(auth()->check() && auth()->user()->isAdmin())
                    @php $dp = ['url' => route('departments.quota', $department), 'delete' => route('departments.destroy', $department), 'number' => $department->number, 'name' => $department->name, 'color' => $department->color, 'quota_professor' => (float) $department->quota_professor, 'quota_dotsent' => (float) $department->quota_dotsent, 'quota_katta' => (float) $department->quota_katta, 'quota_assistent' => (float) $department->quota_assistent]; @endphp
                    <button type="button" class="btn btn-link justify-start" style="color:var(--text)" data-dept="{{ json_encode($dp, JSON_UNESCAPED_UNICODE) }}" onclick="openDept(JSON.parse(this.dataset.dept))"><x-icon name="sun" size="16" /> {{ __('app.edit_department') }}</button>
                @endif
                @if($canManage)
                    <button type="button" onclick="openModal('imageModal')" class="btn btn-link justify-start" style="color:var(--text)"><x-icon name="image" size="16" /> {{ __('app.image') }}</button>
                    <a href="{{ $archive ? route('departments.show', $department) : route('departments.show', ['department' => $department, 'arxiv' => 1]) }}" class="btn btn-link justify-start" style="color:var(--text)"><x-icon name="inbox" size="16" /> {{ $archive ? __('app.show_active') : __('app.archive') }}</a>
                    @if($pendingRequest)<span class="px-3 py-2 text-xs" style="color:var(--warn)">{{ __('app.pending_request') }}</span>
                    @else<button type="button" onclick="openModal('requestModal')" class="btn btn-link justify-start"><x-icon name="check" size="16" /> {{ __('app.request_change') }}</button>@endif
                @endif
            </div>
        </details>
    </div>
</div>

<div class="card tbl-wrap mt-5 overflow-hidden">
    <table class="tbl">
        <thead><tr><th>{{ __('app.col_position') }}</th><th>{{ __('app.quota') }}</th><th>{{ __('app.occupied') }}</th><th>{{ __('app.difference') }}</th><th>{{ __('app.col_status') }}</th></tr></thead>
        <tbody>
            @foreach($quota['positions'] as $pos => $p)
                <tr>
                    <td class="font-medium">{{ __('app.pos.'.$pos) }}</td>
                    <td class="num">{{ Fmt::n($p['quota']) }}</td>
                    <td class="num">{{ Fmt::n($p['occupied']) }}</td>
                    <td class="num">{{ $p['diff'] > 0 ? '−' : ($p['diff'] < 0 ? '+' : '') }}{{ Fmt::n(abs($p['diff'])) }}</td>
                    <td>@include('partials.quota-badge', ['status' => $p['status'], 'short' => true])</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot><tr><td>{{ __('app.total') }}</td><td class="num">{{ Fmt::n($quota['quota']) }}</td><td class="num">{{ Fmt::n($quota['occupied']) }}</td><td class="num">{{ $diffTotal > 0 ? '−' : ($diffTotal < 0 ? '+' : '') }}{{ Fmt::n(abs($diffTotal)) }}</td><td></td></tr></tfoot>
    </table>
</div>
<p class="field-hint">{{ __('app.quota_note') }}</p>

<h2 class="h2 mt-8">{{ __('app.col_staff_list') }}</h2>
<form method="GET" class="no-print mt-3 flex flex-wrap gap-2">
    @if($archive)<input type="hidden" name="arxiv" value="1">@endif
    <div class="relative min-w-[220px] flex-1 sm:max-w-xs">
        <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 muted"><x-icon name="search" size="16" /></span>
        <input name="q" value="{{ request('q') }}" placeholder="{{ __('app.search_staff') }}" class="input" style="padding-left:40px">
    </div>
    <select name="position" class="input" style="width:auto" onchange="this.form.submit()">
        <option value="">{{ __('app.all_positions') }}</option>
        @foreach($positions as $p)<option value="{{ $p }}" @selected(request('position') === $p)>{{ __('app.pos.'.$p) }}</option>@endforeach
    </select>
    <select name="employment" class="input" style="width:auto" onchange="this.form.submit()">
        <option value="">{{ __('app.all_employments') }}</option>
        @foreach($employments as $e)<option value="{{ $e }}" @selected(request('employment') === $e)>{{ __('app.emp.'.$e) }}</option>@endforeach
    </select>
    <button class="btn">{{ __('app.filter') }}</button>
    @if(request()->hasAny(['q','position','employment']))<a href="{{ route('departments.show', $department) }}" class="btn">{{ __('app.reset') }}</a>@endif
</form>

<div class="card tbl-wrap mt-3 overflow-hidden">
    <table class="tbl">
        <thead>
            <tr>
                <th>№</th><th>{{ __('app.col_name') }}</th><th>{{ __('app.col_position') }}</th><th>{{ __('app.col_employment') }}</th>
                @auth<th>{{ __('app.col_rate') }}</th>@endauth
                <th>{{ __('app.col_degree') }}</th>
                @if($canManage)<th>{{ __('app.col_salary') }}</th>@endif
                @auth<th>{{ __('app.col_phone') }}</th>@endauth
                @if($canManage)<th class="no-print">{{ __('app.actions') }}</th>@endif
            </tr>
        </thead>
        <tbody>
            @forelse($employees as $i => $e)
                @php
                    $payload = ['id' => $e->id, 'full_name' => $e->full_name, 'position' => $e->position, 'employment' => $e->employment, 'rate' => $e->rate, 'degree' => $e->degree, 'salary' => $e->salary, 'phone' => $e->phone, 'email' => $e->email, 'notes' => $e->notes, 'is_active' => $e->is_active, 'is_public' => $e->is_public];
                @endphp
                <tr>
                    <td class="muted">{{ $employees->firstItem() + $i }}</td>
                    <td class="font-medium">{{ $e->full_name }}
                        @if(! $e->is_active)<span class="chip chip-plain ml-1">{{ __('app.inactive') }}</span>@endif
                        @if(! $e->is_public)<span class="chip chip-plain ml-1">{{ __('app.hidden_public') }}</span>@endif
                        @auth @if($e->email)<div class="muted text-xs font-normal">{{ $e->email }}</div>@endif @endauth</td>
                    <td>{{ __('app.pos.'.$e->position) }}</td>
                    <td>{{ __('app.emp.'.$e->employment) }}</td>
                    @auth<td>{{ Fmt::n($e->rate) }}</td>@endauth
                    <td>@if($e->degree)<span class="chip chip-plain chip-nodot" title="{{ __('app.pay.'.$e->degree) }}">{{ \App\Support\Pay::short($e->degree) }}</span>@else — @endif</td>
                    @if($canManage)<td class="whitespace-nowrap font-semibold">{{ \App\Support\Pay::money($e->salary) }}</td>@endif
                    @auth<td>{{ $e->phone ?: '—' }}</td>@endauth
                    @if($canManage)
                        <td class="no-print whitespace-nowrap">
                            @if($archive)
                                <form method="POST" action="{{ route('employees.restore', $e->id) }}" class="inline">@csrf<button class="btn btn-soft btn-sm">{{ __('app.restore') }}</button></form>
                            @else
                                <button type="button" class="btn btn-soft btn-sm" data-employee="{{ json_encode($payload, JSON_UNESCAPED_UNICODE) }}" onclick="openEmployee(JSON.parse(this.dataset.employee))">{{ __('app.edit') }}</button>
                                <form method="POST" action="{{ route('employees.destroy', $e) }}" class="ml-1 inline" onsubmit="return confirm('{{ __('app.confirm_delete') }}')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">{{ __('app.archive') }}</button></form>
                            @endif
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="8" class="py-10 text-center muted">{{ __('app.nothing_found') }}@guest<div class="mt-1 text-xs">{{ __('app.contact_login') }}</div>@endguest</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $employees->links() }}</div>
@if(auth()->check() && auth()->user()->isAdmin())@include('partials.dept-modal')@endif

@if($canManage)
    {{-- Xodim modali --}}
    <div id="empModal" class="modal">
        <form id="empForm" method="POST" class="card space-y-3" style="max-width:560px">
            @csrf
            <input type="hidden" name="_method" id="empMethod" value="POST">
            <h3 id="empTitle" class="h1" style="font-size:18px"></h3>
            <label class="block text-sm font-semibold">{{ __('app.col_name') }} *<input name="full_name" id="f_full_name" required class="input"></label>
            <div class="grid grid-cols-2 gap-3">
                <label class="block text-sm font-semibold">{{ __('app.col_position') }} *
                    <select name="position" id="f_position" class="input">@foreach($positions as $p)<option value="{{ $p }}">{{ __('app.pos.'.$p) }}</option>@endforeach</select></label>
                <label class="block text-sm font-semibold">{{ __('app.col_employment') }} *
                    <select name="employment" id="f_employment" class="input">@foreach($employments as $p)<option value="{{ $p }}">{{ __('app.emp.'.$p) }}</option>@endforeach</select></label>
                <label class="block text-sm font-semibold">{{ __('app.col_rate') }} *<input type="number" step="0.05" min="0" max="2" name="rate" id="f_rate" required class="input"></label>
                <label class="block text-sm font-semibold">{{ __('app.col_phone') }}<input name="phone" id="f_phone" class="input"></label>
                <label class="block text-sm font-semibold">{{ __('app.col_email') }}<input type="email" name="email" id="f_email" class="input"></label>
            </div>
            <div id="tierWrap">
                <div class="label">{{ __('app.degree_pick') }}</div>
                <div id="tierList" class="space-y-2"></div>
                <p id="noTier" class="field-hint" style="display:none">{{ __('app.no_tiers') }}</p>
            </div>
            <div>
                <label class="label" for="f_salary">{{ __('app.col_salary') }}</label>
                <input type="number" min="0" max="99999999" step="1000" name="salary" id="f_salary" class="input">
                <p class="field-hint">{{ __('app.salary_hint') }}</p>
            </div>
            <p id="freeHint" class="alert alert-warn" style="display:none"></p>
            <label class="flex items-start gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" id="f_is_active" value="1" class="mt-1"> <span>{{ __('app.show_active') }} <span class="block field-hint">{{ __('app.inactive_hint') }}</span></span></label>
            <label class="flex items-start gap-2 text-sm"><input type="hidden" name="is_public" value="0"><input type="checkbox" name="is_public" id="f_is_public" value="1" class="mt-1"> <span>{{ __('app.public_hint') }}</span></label>
            <label class="block text-sm font-semibold">{{ __('app.notes') }}<textarea name="notes" id="f_notes" rows="2" class="input"></textarea></label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('empModal')" class="btn">{{ __('app.cancel') }}</button>
                <button class="btn btn-primary">{{ __('app.save') }}</button>
            </div>
        </form>
    </div>

    {{-- Import modali --}}
    <div id="importModal" class="modal">
        <form method="POST" action="{{ route('import', $department) }}" enctype="multipart/form-data" class="card space-y-3">
            @csrf
            <h3 class="h2">{{ __('app.import') }} (.xlsx)</h3>
            <p class="text-sm muted">{{ __('app.import_hint') }} <a class="underline" style="color:var(--brand)" href="{{ route('import.template', $department) }}">{{ __('app.template') }}</a></p>
            <input type="file" name="file" accept=".xlsx,.xls" required class="input" style="padding-top:10px">
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('importModal')" class="btn">{{ __('app.cancel') }}</button>
                <button class="btn btn-primary">{{ __('app.import') }}</button>
            </div>
        </form>
    </div>

    {{-- Kvota so'rovi --}}
    <div id="requestModal" class="modal">
        <form method="POST" action="{{ route('requests.store', $department) }}" class="card space-y-3">
            @csrf
            <h3 class="h2">{{ __('app.request_change') }}</h3>
            <div class="grid grid-cols-2 gap-3">
                @foreach(['quota_professor' => 'professor', 'quota_dotsent' => 'dotsent', 'quota_katta' => 'katta_oqituvchi', 'quota_assistent' => 'assistent'] as $field => $pos)
                    <label class="block text-sm font-semibold">{{ __('app.pos.'.$pos) }}<input type="number" step="0.25" min="0" name="{{ $field }}" value="{{ (float) $department->{$field} }}" required class="input"></label>
                @endforeach
            </div>
            <label class="block text-sm font-semibold">{{ __('app.reason') }} *<textarea name="reason" rows="3" required minlength="5" class="input"></textarea></label>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('requestModal')" class="btn">{{ __('app.cancel') }}</button>
                <button class="btn btn-coral">{{ __('app.send') }}</button>
            </div>
        </form>
    </div>

    {{-- Rasm modali --}}
    <div id="imageModal" class="modal">
        <div class="card space-y-3">
            <h3 class="h2">{{ __('app.image') }}</h3>
            <p class="text-sm muted">{{ __('app.image_hint') }}</p>
            <form method="POST" action="{{ route('departments.image', $department) }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <input type="file" name="image" accept="image/*" required class="input" style="padding-top:10px">
                <button class="btn btn-primary">{{ __('app.upload') }}</button>
            </form>
            @if($department->image)
                <form method="POST" action="{{ route('departments.image', $department) }}">@csrf<input type="hidden" name="remove" value="1">
                    <button class="btn btn-danger btn-sm">{{ __('app.remove_image') }}</button></form>
            @endif
            <div class="text-right"><button type="button" onclick="closeModal('imageModal')" class="btn">{{ __('app.close') }}</button></div>
        </div>
    </div>

    @php $freeByPos = collect($quota['positions'])->map(fn ($p) => \App\Support\Fmt::n($p['diff']))->all(); @endphp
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
            const d = e || {full_name: '', position: 'dotsent', employment: 'asosiy', rate: 1, degree: '', salary: '', phone: '', email: '', notes: '', is_active: true, is_public: true};
            for (const k of ['full_name','position','employment','rate','phone','email','notes']) {
                document.getElementById('f_' + k).value = d[k] ?? '';
            }
            renderTiers(d.degree);
            document.getElementById('f_salary').value = d.salary ?? '';
            salaryTouched = !!e && d.salary !== null;
            document.getElementById('f_is_active').checked = !!d.is_active;
            document.getElementById('f_is_public').checked = !!d.is_public;
            freeHint();
            openModal('empModal');
        }
        const tiersByPos = @json(\App\Support\Pay::forJs());
        const baseWord = @json(__('app.base_pay'));
        let salaryTouched = false;
        const fmtMoney = n => new Intl.NumberFormat('ru-RU').format(n).replace(/\u00a0/g, ' ');
        function renderTiers(selected) {
            const pos = document.getElementById('f_position').value, list = document.getElementById('tierList');
            const tiers = tiersByPos[pos] || [];
            list.innerHTML = '';
            tiers.forEach((t, i) => {
                const lab = document.createElement('label'); lab.className = 'tier';
                const r = document.createElement('input'); r.type = 'radio'; r.name = 'degree'; r.value = t.key;
                r.checked = selected ? selected === t.key : i === tiers.length - 1;
                r.addEventListener('change', () => { salaryTouched = false; autoSalary(); });
                const txt = document.createElement('span'); txt.className = 't-text'; txt.textContent = t.label;
                const sum = document.createElement('span'); sum.className = 't-sum'; sum.innerHTML = fmtMoney(t.amount) + '<small>' + baseWord + '</small>';
                lab.append(r, txt, sum); list.append(lab);
            });
            document.getElementById('tierWrap').style.display = tiers.length ? '' : 'none';
        }
        function autoSalary() {
            if (salaryTouched) return;
            const pos = document.getElementById('f_position').value, rate = parseFloat(document.getElementById('f_rate').value) || 0;
            const sel = document.querySelector('#tierList input:checked');
            const t = sel && (tiersByPos[pos] || []).find(x => x.key === sel.value);
            document.getElementById('f_salary').value = t ? Math.round(t.amount * rate) : '';
        }
        document.getElementById('f_position').addEventListener('change', () => { renderTiers(null); salaryTouched = false; autoSalary(); });
        document.getElementById('f_rate').addEventListener('input', autoSalary);
        document.getElementById('f_salary').addEventListener('input', () => salaryTouched = true);
        const freeByPos = @json($freeByPos);
        const freeText = @json(__('app.free_hint'));
        function freeHint() {
            const p = document.getElementById('f_position').value;
            const el = document.getElementById('freeHint');
            el.textContent = (p in freeByPos) ? freeText.replace(':n', freeByPos[p]) : '';
            el.style.display = el.textContent ? 'block' : 'none';
        }
        document.getElementById('f_position').addEventListener('change', freeHint);
    </script>
    @endpush
@endif
@endsection
