<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public const LOCALES = ['uz', 'ru', 'en'];

    public function handle(Request $request, Closure $next)
    {
        $locale = session('locale', config('app.locale'));
        app()->setLocale(in_array($locale, self::LOCALES) ? $locale : 'uz');

        return $next($request);
    }
}
