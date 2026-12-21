<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    private function rules(): array
    {
        return [
            'full_name' => 'required|string|max:150',
            'position' => ['required', Rule::in(Employee::POSITIONS)],
            'employment' => ['required', Rule::in(Employee::EMPLOYMENTS)],
            'rate' => 'required|numeric|min:0|max:2',
            'degree' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:150',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function store(Request $request, Department $department)
    {
        abort_unless($request->user()->canManage($department), 403);
        $department->employees()->create($request->validate($this->rules()));

        return back()->with('ok', __('app.saved'));
    }

    public function update(Request $request, Employee $employee)
    {
        abort_unless($request->user()->canManage($employee->department_id), 403);
        $employee->update($request->validate($this->rules()));

        return back()->with('ok', __('app.saved'));
    }

    public function destroy(Request $request, Employee $employee)
    {
        abort_unless($request->user()->canManage($employee->department_id), 403);
        $employee->delete();

        return back()->with('ok', __('app.deleted'));
    }
}
