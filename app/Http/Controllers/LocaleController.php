<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;

class LocaleController extends Controller
{
    public function set(string $locale)
    {
        if (in_array($locale, SetLocale::LOCALES, true)) {
            session(['locale' => $locale]);
        }

        return redirect()->back();
    }
}
