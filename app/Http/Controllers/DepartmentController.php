<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\DepartmentImage;
use App\Models\Employee;
use App\Services\QuotaService;
use App\Support\Audit;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public static function employeesQuery(Request $request, Department $department, bool $manage)
    {
        $q = trim((string) $request->query('q', ''));
        $archive = $manage && $request->boolean('arxiv');

        return $department->employees()
            ->when($archive, fn ($x) => $x->onlyTrashed())
            ->unless($manage, fn ($x) => $x->where('is_active', true)->where('is_public', true))
            ->when($manage && ! $archive && $request->query('holat') === 'nofaol', fn ($x) => $x->where('is_active', false))
            ->when($q !== '', fn ($x) => $x->whereRaw('LOWER(full_name) LIKE ?', ['%'.mb_strtolower($q).'%']))
            ->when(in_array($request->query('position'), Employee::POSITIONS, true), fn ($x) => $x->where('position', $request->query('position')))
            ->when(in_array($request->query('employment'), Employee::EMPLOYMENTS, true), fn ($x) => $x->where('employment', $request->query('employment')))
            ->orderByRaw("CASE position WHEN 'mudir' THEN 0 WHEN 'professor' THEN 1 WHEN 'dotsent' THEN 2 WHEN 'katta_oqituvchi' THEN 3 WHEN 'assistent' THEN 4 ELSE 5 END")
            ->orderBy('full_name');
    }

    public function show(Request $request, Department $department, QuotaService $quota)
    {
        $manage = $request->user()?->canManage($department) ?? false;

        return view('departments.show', [
            'department' => $department,
            'employees' => self::employeesQuery($request, $department, $manage)->paginate(12)->withQueryString(),
            'quota' => $quota->forDepartment($department),
            'canManage' => $manage,
            'archive' => $manage && $request->boolean('arxiv'),
            'pendingRequest' => $department->quotaRequests()->where('status', 'pending')->latest()->first(),
        ]);
    }

    public function print(Request $request, Department $department, QuotaService $quota)
    {
        return view('departments.print', [
            'department' => $department,
            'employees' => self::employeesQuery($request, $department, false)->get(),
            'quota' => $quota->forDepartment($department),
        ]);
    }

    public function cover(Department $department)
    {
        $img = DepartmentImage::where('department_id', $department->id)->firstOrFail();

        return response(base64_decode($img->data), 200, [
            'Content-Type' => $img->mime,
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function image(Request $request, Department $department)
    {
        abort_unless($request->user()->canManage($department), 403);

        if ($request->boolean('remove')) {
            DepartmentImage::where('department_id', $department->id)->delete();
            $department->update(['image' => null]);
            Audit::record('department.image_removed', $department->name, 'department', $department->id, $department->id);

            return back()->with('ok', __('app.saved'));
        }

        $request->validate(['image' => 'required|image|mimes:jpg,jpeg,png,webp|max:6144']);
        $data = $this->shrink($request->file('image')->getRealPath());
        if (! $data) {
            return back()->withErrors(['image' => __('app.import_bad_file')]);
        }
        DepartmentImage::updateOrCreate(['department_id' => $department->id], ['mime' => 'image/jpeg', 'data' => base64_encode($data)]);
        $department->update(['image' => 'db:'.time()]);
        Audit::record('department.image_set', $department->name, 'department', $department->id, $department->id);

        return back()->with('ok', __('app.saved'));
    }

    /** Rasmni 1000 px gacha kichraytirib JPEG qiladi (bazada joy tejash uchun). */
    private function shrink(string $path): ?string
    {
        $info = @getimagesize($path);
        if (! $info) {
            return null;
        }
        $src = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => false,
        };
        if (! $src) {
            return null;
        }
        [$w, $h] = $info;
        $scale = min(1, 1000 / max($w, $h));
        $dst = imagecreatetruecolor((int) round($w * $scale), (int) round($h * $scale));
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $h);
        ob_start();
        imagejpeg($dst, null, 80);

        return ob_get_clean();
    }

    public function quota(Request $request, Department $department)
    {
        $data = $request->validate([
            'number' => ['required', 'integer', 'min:1', 'max:999', \Illuminate\Validation\Rule::unique('departments', 'number')->ignore($department->id)],
            'name' => 'required|string|max:150',
            'quota_professor' => 'required|numeric|min:0|max:999',
            'quota_dotsent' => 'required|numeric|min:0|max:999',
            'quota_katta' => 'required|numeric|min:0|max:999',
            'quota_assistent' => 'required|numeric|min:0|max:999',
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
        $department->fill(array_filter($data, fn ($v) => $v !== null));
        $dirty = $department->getDirty();
        $old = array_intersect_key($department->getOriginal(), $dirty);
        $department->save();
        if ($dirty) {
            Audit::record('department.updated', $department->name, 'department', $department->id, $department->id, ['old' => $old, 'new' => $dirty]);
        }

        return back()->with('ok', __('app.saved'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'number' => ['required', 'integer', 'min:1', 'max:999', 'unique:departments,number'],
            'name' => 'required|string|max:150',
            'quota_professor' => 'required|numeric|min:0|max:999',
            'quota_dotsent' => 'required|numeric|min:0|max:999',
            'quota_katta' => 'required|numeric|min:0|max:999',
            'quota_assistent' => 'required|numeric|min:0|max:999',
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
        $data['color'] = $data['color'] ?? '#4B32E0';
        $d = Department::create($data);
        Audit::record('department.created', $d->name, 'department', $d->id, $d->id);

        return redirect()->route('departments.show', $d)->with('ok', __('app.saved'));
    }

    public function destroy(Department $department)
    {
        if ($department->employees()->withTrashed()->exists() || $department->users()->exists()) {
            return back()->withErrors(['delete' => __('app.dept_not_empty')]);
        }
        Audit::record('department.deleted', $department->name, 'department', $department->id);
        $department->delete();

        return redirect()->route('home')->with('ok', __('app.deleted'));
    }
}
