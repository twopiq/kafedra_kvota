<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Support\Audit;

class UserController extends Controller
{
    public function index()
    {
        return view('users', [
            'users' => User::with('department')->when(($q = trim((string) request('q', ''))) !== '', fn ($x) => $x->where(fn ($w) => $w->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($q).'%'])->orWhereRaw('LOWER(email) LIKE ?', ['%'.mb_strtolower($q).'%'])))->orderBy('id')->get(),
            'departments' => Department::orderBy('number')->get(),
        ]);
    }

    private function rules(?User $user = null): array
    {
        return [
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::in(User::ROLES)],
            'department_id' => ['nullable', 'required_if:role,mudir', 'exists:departments,id'],
            'password' => [$user ? 'nullable' : 'required', \App\Http\Controllers\AuthController::passwordRule()],
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['department_id'] = $data['role'] === 'mudir' ? $data['department_id'] : null;
        $u = User::create($data);
        Audit::record('user.created', $u->email.' ('.$u->role.')', 'user', $u->id);

        return back()->with('ok', __('app.saved'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate($this->rules($user));
        $data['department_id'] = $data['role'] === 'mudir' ? $data['department_id'] : null;
        if (empty($data['password'])) {
            unset($data['password']);
        }
        if ($user->id === $request->user()->id && $data['role'] !== 'admin') {
            return back()->withErrors(['role' => __('app.cant_demote_self')]);
        }
        $before = $user->only(['name', 'email', 'role', 'department_id']);
        $user->update($data);
        Audit::record('user.updated', $user->email, 'user', $user->id, null, ['old' => $before, 'new' => Audit::clean($user->getChanges())]);

        return back()->with('ok', __('app.saved'));
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['role' => __('app.cant_delete_self')]);
        }
        Audit::record('user.deleted', $user->email, 'user', $user->id);
        $user->delete();

        return back()->with('ok', __('app.deleted'));
    }
}
