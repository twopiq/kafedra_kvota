@extends('layouts.app')
@section('title', __('app.users'))
@section('content')
@php $in = 'rounded-md border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-600 dark:bg-slate-900'; @endphp
<div class="mb-4 flex items-center justify-between">
    <h1 class="text-2xl font-bold">{{ __('app.users') }}</h1>
    <button type="button" onclick="openUser()" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">+ {{ __('app.add_user') }}</button>
</div>

<div class="overflow-x-auto rounded-xl bg-white shadow dark:bg-slate-800">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-700/50">
            <tr><th class="px-4 py-3">{{ __('app.full_name') }}</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">{{ __('app.role_label') }}</th><th class="px-4 py-3">{{ __('app.department') }}</th><th></th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
            @foreach($users as $u)
                @php $payload = ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'department_id' => $u->department_id]; @endphp
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $u->name }}</td>
                    <td class="px-4 py-3">{{ $u->email }}</td>
                    <td class="px-4 py-3">{{ __('app.role.'.$u->role) }}</td>
                    <td class="px-4 py-3">{{ $u->department ? $u->department->number.'. '.$u->department->name : '—' }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-right">
                        <button type="button" class="text-blue-600 hover:underline" data-user="{{ json_encode($payload, JSON_UNESCAPED_UNICODE) }}" onclick="openUser(JSON.parse(this.dataset.user))">{{ __('app.edit') }}</button>
                        @if($u->id !== auth()->id())
                            <form method="POST" action="{{ route('users.destroy', $u) }}" class="ml-2 inline" onsubmit="return confirm('{{ __('app.confirm_delete') }}')">@csrf @method('DELETE')<button class="text-red-600 hover:underline">{{ __('app.delete') }}</button></form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div id="userModal" class="fixed inset-0 z-40 hidden items-center justify-center bg-black/50 p-4">
    <form id="userForm" method="POST" class="w-full max-w-md space-y-3 rounded-xl bg-white p-5 dark:bg-slate-800">
        @csrf
        <input type="hidden" name="_method" id="u_method" value="POST">
        <h3 id="u_title" class="text-lg font-bold"></h3>
        <label class="block text-sm">{{ __('app.full_name') }}<input name="name" id="u_name" required class="{{ $in }} mt-1 w-full"></label>
        <label class="block text-sm">Email<input type="email" name="email" id="u_email" required class="{{ $in }} mt-1 w-full"></label>
        <label class="block text-sm">{{ __('app.role_label') }}
            <select name="role" id="u_role" onchange="toggleDept()" class="{{ $in }} mt-1 w-full">@foreach(\App\Models\User::ROLES as $r)<option value="{{ $r }}">{{ __('app.role.'.$r) }}</option>@endforeach</select></label>
        <label id="u_deptWrap" class="hidden text-sm">{{ __('app.department') }}
            <select name="department_id" id="u_dept" class="{{ $in }} mt-1 w-full"><option value="">—</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->number }}. {{ $d->name }}</option>@endforeach</select></label>
        <label class="block text-sm">{{ __('app.password') }} <span id="u_passHint" class="text-xs text-slate-500"></span><input type="password" name="password" id="u_password" class="{{ $in }} mt-1 w-full"></label>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="closeModal('userModal')" class="rounded-md bg-slate-200 px-4 py-2 text-sm dark:bg-slate-700">{{ __('app.cancel') }}</button>
            <button class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">{{ __('app.save') }}</button>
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
