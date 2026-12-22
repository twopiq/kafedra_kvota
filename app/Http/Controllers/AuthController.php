<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public static function passwordRule(): Password
    {
        return Password::min(10)->letters()->numbers();
    }

    public function showLogin()
    {
        return Auth::check() ? redirect()->route(Auth::user()->isAdmin() ? 'admin' : 'home') : view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required']);
        $key = 'login:'.mb_strtolower($data['email']).'|'.$request->ip();

        if (\App\Models\Setting::bool('login_lockout') && RateLimiter::tooManyAttempts($key, 5)) {
            Audit::record('auth.locked', $data['email']);

            return back()->withErrors(['email' => __('app.too_many_attempts', ['s' => RateLimiter::availableIn($key)])])->onlyInput('email');
        }

        if (Auth::attempt($data, $request->boolean('remember'))) {
            RateLimiter::clear($key);
            $request->session()->regenerate();
            Audit::record('auth.login', $data['email']);

            return redirect()->intended(Auth::user()->isAdmin() ? route('admin') : route('home'));
        }

        RateLimiter::hit($key, 300);
        Audit::record('auth.failed', $data['email']);

        return back()->withErrors(['email' => __('app.login_failed')])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Audit::record('auth.logout', $request->user()?->email);
        Auth::logout();
        $locale = session('locale');
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        if ($locale) {
            session(['locale' => $locale]);
        }

        return redirect()->route('home');
    }

    public function profile()
    {
        return view('profile', ['user' => Auth::user()->load('department')]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'current_password' => 'nullable|required_with:password|current_password',
            'password' => ['nullable', 'confirmed', self::passwordRule()],
        ]);

        $user->name = $data['name'];
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
            Audit::record('auth.password_changed', $user->email, 'user', $user->id);
        }
        $user->save();

        return back()->with('ok', __('app.saved'));
    }
}
