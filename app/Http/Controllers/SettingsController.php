<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Setting;
use App\Support\Audit;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index()
    {
        return view('admin.settings', [
            's' => Setting::all_() + Setting::DEFAULTS,
            'demoCount' => Employee::withTrashed()->where('notes', '[namuna]')->count(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['site_name' => 'required|string|max:60', 'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/']]);
        $old = Setting::all_();
        foreach ($data as $k => $v) {
            Setting::put($k, $v);
        }
        foreach (['include_hourly', 'warn_overflow', 'login_lockout'] as $k) {
            Setting::put($k, $request->boolean($k) ? '1' : '0');
        }
        Audit::record('settings.updated', 'Sozlamalar saqlandi', null, null, null, ['old' => array_intersect_key($old, Setting::DEFAULTS), 'new' => array_intersect_key(Setting::all_(), Setting::DEFAULTS)]);

        return back()->with('ok', __('app.saved'));
    }

    /** Namuna xodimlarni (notes = [namuna]) butunlay o'chiradi. */
    public function clearDemo()
    {
        $n = Employee::withTrashed()->where('notes', '[namuna]')->get()->each->forceDelete()->count();
        Audit::record('settings.updated', "Namuna xodimlar o'chirildi: $n");

        return back()->with('ok', __('app.demo_cleared', ['n' => $n]));
    }
}
