@extends('layouts.admin')
@section('title', __('app.users'))
@section('subtitle', __('app.users_sub'))
@section('actions')<button type="button" onclick="openUser()" class="btn btn-primary"><x-icon name="plus" /> {{ __('app.add_user') }}</button>@endsection
@section('content')
@php
    $roleTone = ['admin' => 'chip-ok', 'moderator' => 'chip-ok', 'mudir' => 'chip-ok', 'kuzatuvchi' => 'chip-ok'];
    $scope = fn ($u) => match ($u->role) { 'admin' => '—', 'moderator' => __('app.all_departments'), 'kuzatuvchi' => __('app.read_only'), default => $u->department ? $u->department->number.'-'.__('app.kafedra_word') : '—' };
    $perms = [
        __('app.perm_view') => [1, 1, 1, 1], __('app.perm_export') => [1, 1, 1, 1], __('app.perm_edit_staff') => [1, 1, 1, 0],
        __('app.perm_all_depts') => [1, 1, 0, 0], __('app.perm_quota') => [1, 0, 0, 0], __('app.perm_roles') => [1, 0, 0, 0], __('app.perm_backup') => [1, 0, 0, 0],
    ];
@endphp
<form method="GET" class="relative mb-4 max-w-md">
    <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 muted"><x-icon name="search" size="16" /></span>
    <input name="q" value="{{ request('q') }}" placeholder="{{ __('app.users_search') }}" class="input" style="padding-left:40px">
</form>
<div class="card tbl-wrap overflow-hidden">
    <table class="tbl">
        <thead><tr><th>{{ __('app.full_name') }}</th><th>Email</th><th>{{ __('app.role_label') }}</th><th>{{ __('app.scope') }}</th><th>{{ __('app.actions') }}</th></tr></thead>
        <tbody>
            @foreach($users as $u)
                @php $payload = ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'department_id' => $u->department_id]; @endphp
                <tr>
                    <td class="font-semibold">{{ $u->name }}</td>
                    <td>{{ $u->email }}</td>
                    <td><span class="chip chip-ok">{{ __('app.role.'.$u->role) }}</span></td>
                    <td>{{ $scope($u) }}</td>
                    <td class="whitespace-nowrap">
                        <button type="button" class="btn btn-soft btn-sm" data-user="{{ json_encode($payload, JSON_UNESCAPED_UNICODE) }}" onclick="openUser(JSON.parse(this.dataset.user))">{{ __('app.edit') }}</button>
                        @if($u->id !== auth()->id())
                            <form method="POST" action="{{ route('users.destroy', $u) }}" class="ml-1 inline" onsubmit="return confirm('{{ __('app.confirm_delete') }}')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">{{ __('app.delete') }}</button></form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<h2 class="h2 mb-3 mt-8">{{ __('app.role_rights') }}</h2>
<div class="card tbl-wrap overflow-hidden">
    <table class="tbl">
        <thead><tr><th>{{ __('app.right') }}</th>@foreach(['admin', 'moderator', 'mudir', 'kuzatuvchi'] as $r)<th class="text-center">{{ __('app.role.'.$r) }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach($perms as $label => $cols)
                <tr><td class="font-semibold">{{ $label }}</td>@foreach($cols as $c)<td class="text-center">@if($c)<span style="color:var(--ok)"><x-icon name="check" /></span>@else<span class="muted">—</span>@endif</td>@endforeach</tr>
            @endforeach
        </tbody>
    </table>
</div>

<div id="userModal" class="modal">
    <form id="userForm" method="POST" class="card space-y-3">
        @csrf
        <input type="hidden" name="_method" id="u_method" value="POST">
        <h3 id="u_title" class="h2"></h3>
        <label class="block text-sm font-semibold">{{ __('app.full_name') }}<input name="name" id="u_name" required class="input"></label>
        <label class="block text-sm font-semibold">Email<input type="email" name="email" id="u_email" required class="input"></label>
        <label class="block text-sm font-semibold">{{ __('app.role_label') }}
            <select name="role" id="u_role" onchange="toggleDept()" class="input">@foreach(\App\Models\User::ROLES as $r)<option value="{{ $r }}">{{ __('app.role.'.$r) }}</option>@endforeach</select></label>
        <label id="u_deptWrap" class="hidden text-sm font-semibold">{{ __('app.department') }}
            <select name="department_id" id="u_dept" class="input"><option value="">—</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->number }}. {{ $d->name }}</option>@endforeach</select></label>
        <label class="block text-sm font-semibold">{{ __('app.password') }} <span id="u_passHint" class="field-hint"></span><input type="password" name="password" id="u_password" class="input"></label>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="closeModal('userModal')" class="btn">{{ __('app.cancel') }}</button>
            <button class="btn btn-primary">{{ __('app.save') }}</button>
        </div>
    </form>
</div>
@push('scripts')
<script>
    const uStore = @json(route('users.store'));
    const uUpdate = @json(route('users.update', ['user' => '__ID__']));
    const uTitles = @json(['add' => __('app.add_user'), 'edit' => __('app.edit'), 'keep' => __('app.keep_password')]);
    function toggleDept() {
        const on = document.getElementById('u_role').value === 'mudir';
        document.getElementById('u_deptWrap').classList.toggle('hidden', !on);
        document.getElementById('u_deptWrap').classList.toggle('block', on);
    }
    function openUser(u) {
        const f = document.getElementById('userForm');
        f.action = u ? uUpdate.replace('__ID__', u.id) : uStore;
        document.getElementById('u_method').value = u ? 'PUT' : 'POST';
        document.getElementById('u_title').textContent = u ? uTitles.edit : uTitles.add;
        document.getElementById('u_passHint').textContent = u ? '(' + uTitles.keep + ')' : '*';
        document.getElementById('u_password').required = !u;
        document.getElementById('u_name').value = u ? u.name : '';
        document.getElementById('u_email').value = u ? u.email : '';
        document.getElementById('u_role').value = u ? u.role : 'kuzatuvchi';
        document.getElementById('u_dept').value = u && u.department_id ? u.department_id : '';
        document.getElementById('u_password').value = '';
        toggleDept();
        openModal('userModal');
    }
</script>
@endpush
@endsection
