<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Services\QuotaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    public static function employeesQuery(Request $request, Department $department)
    {
        $q = trim((string) $request->query('q', ''));

        return $department->employees()
            ->when($q !== '', fn ($x) => $x->whereRaw('LOWER(full_name) LIKE ?', ['%'.mb_strtolower($q).'%']))
            ->when(in_array($request->query('position'), Employee::POSITIONS, true), fn ($x) => $x->where('position', $request->query('position')))
            ->when(in_array($request->query('employment'), Employee::EMPLOYMENTS, true), fn ($x) => $x->where('employment', $request->query('employment')))
            ->orderByRaw("CASE position WHEN 'mudir' THEN 0 WHEN 'professor' THEN 1 WHEN 'dotsent' THEN 2 WHEN 'katta_oqituvchi' THEN 3 WHEN 'assistent' THEN 4 ELSE 5 END")
            ->orderBy('full_name');
    }

    public function show(Request $request, Department $department, QuotaService $quota)
    {
        $employees = self::employeesQuery($request, $department)->paginate(12)->withQueryString();

        return view('departments.show', [
            'department' => $department,
            'employees' => $employees,
            'quota' => $quota->forDepartment($department),
            'canManage' => $request->user()?->canManage($department) ?? false,
        ]);
    }

    public function print(Request $request, Department $department, QuotaService $quota)
    {
        return view('departments.print', [
            'department' => $department,
            'employees' => self::employeesQuery($request, $department)->get(),
            'quota' => $quota->forDepartment($department),
        ]);
    }

    public function image(Request $request, Department $department)
    {
        abort_unless($request->user()->canManage($department), 403);

        if ($request->boolean('remove')) {
            $this->deleteImage($department);
            $department->update(['image' => null]);

            return back()->with('ok', __('app.saved'));
        }

        $request->validate(['image' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096']);
        $this->deleteImage($department);
        $department->update(['image' => $request->file('image')->store('departments', 'public')]);

        return back()->with('ok', __('app.saved'));
    }

    public function quota(Request $request, Department $department)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'quota_professor' => 'required|numeric|min:0|max:999',
            'quota_dotsent' => 'required|numeric|min:0|max:999',
            'quota_katta' => 'required|numeric|min:0|max:999',
            'quota_assistent' => 'required|numeric|min:0|max:999',
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
        $department->update(array_filter($data, fn ($v) => $v !== null));

        return back()->with('ok', __('app.saved'));
    }

    private function deleteImage(Department $d): void
    {
        if ($d->image) {
            Storage::disk('public')->delete($d->image);
        }
    }
}
