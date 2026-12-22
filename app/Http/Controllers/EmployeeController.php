<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Services\QuotaService;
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
            'rate' => 'required|numeric|min:0.05|max:2',
            'degree' => 'nullable|string|max:20',
            'salary' => 'nullable|integer|min:0|max:99999999',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:150',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    private function data(Request $request): array
    {
        $data = $request->validate($this->rules());
        // daraja lavozimga mos jadval qatori bo'lishi shart; jadvalsiz lavozimda daraja yo'q
        $tiers = \App\Support\Pay::tiers($data['position']);
        if ($tiers) {
            $data['degree'] = isset($tiers[$data['degree'] ?? '']) ? $data['degree'] : \App\Support\Pay::defaultTier($data['position']);
            $data['salary'] = ($data['salary'] ?? null) !== null ? $data['salary'] : \App\Support\Pay::salary($data['position'], $data['degree'], (float) $data['rate']);
        } else {
            $data['degree'] = null;
        }

        return $data + [
            // forma yashirin "0" yuboradi; kalit umuman bo'lmasa — standart: faol va ommaviy
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            'is_public' => $request->has('is_public') ? $request->boolean('is_public') : true,
        ];
    }

    /** Kvota oshsa: mudir uchun blok, admin/moderator uchun ogohlantirish. */
    private function guard(Request $request, Department $d, array $data, QuotaService $quota, ?Employee $existing = null)
    {
        $over = \App\Models\Setting::bool('warn_overflow') ? $quota->overflow($d, $data, $existing) : null;
        if (! $over) {
            return [null, null];
        }
        $msg = __('app.quota_exceeded', ['position' => __('app.pos.'.$data['position']), 'quota' => $over['quota'], 'after' => $over['after']]);

        return $request->user()->role === 'mudir'
            ? [back()->withInput()->withErrors(['rate' => $msg.' '.__('app.ask_quota_change')]), null]
            : [null, $msg];
    }

    public function store(Request $request, Department $department, QuotaService $quota)
    {
        abort_unless($request->user()->canManage($department), 403);
        $data = $this->data($request);
        [$block, $warn] = $this->guard($request, $department, $data, $quota);
        if ($block) {
            return $block;
        }
        $department->employees()->create($data);

        return back()->with('ok', __('app.saved'))->with('warn', $warn);
    }

    public function update(Request $request, Employee $employee, QuotaService $quota)
    {
        abort_unless($request->user()->canManage($employee->department_id), 403);
        $data = $this->data($request);
        [$block, $warn] = $this->guard($request, $employee->department, $data, $quota, $employee);
        if ($block) {
            return $block;
        }
        $employee->update($data);

        return back()->with('ok', __('app.saved'))->with('warn', $warn);
    }

    /** O'chirish = arxivlash (soft delete). */
    public function destroy(Request $request, Employee $employee)
    {
        abort_unless($request->user()->canManage($employee->department_id), 403);
        $employee->delete();

        return back()->with('ok', __('app.archived'));
    }

    public function restore(Request $request, int $id, QuotaService $quota)
    {
        $employee = Employee::onlyTrashed()->findOrFail($id);
        abort_unless($request->user()->canManage($employee->department_id), 403);
        $employee->restore();

        return back()->with('ok', __('app.restored'));
    }
}
