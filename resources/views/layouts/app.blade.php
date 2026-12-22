@use('App\Support\Fmt')
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.head')
    <title>@yield('title', \App\Models\Setting::get('site_name')) — {{ \App\Models\Setting::get('site_name') }}</title>
</head>
<body class="min-h-screen flex flex-col">
<header style="background: var(--card); border-bottom: 1px solid var(--line)" class="sticky top-0 z-30">
    <div class="wrap flex flex-wrap items-center gap-x-6 gap-y-0">
        <a href="{{ route('home') }}" class="flex items-center gap-3 py-3"><span class="logo">KX</span><span class="font-semibold">{{ \App\Models\Setting::get('site_name') }}</span></a>
        <nav class="flex flex-wrap items-center">
            @auth
                <a href="{{ route('home') }}" class="nav-link {{ request()->routeIs('home', 'departments.*', 'employees.*') ? 'on' : '' }}">{{ __('app.departments') }}</a>
                <a href="{{ route('stats') }}" class="nav-link {{ request()->routeIs('stats') ? 'on' : '' }}">{{ __('app.stats') }}</a>
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin') }}" class="nav-link">{{ __('app.admin_panel') }}</a>
                @elseif(auth()->user()->role === 'moderator')
                    <a href="{{ route('requests') }}" class="nav-link">{{ __('app.requests_history') }}</a>
                @endif
            @endauth
        </nav>
        <div class="ml-auto flex items-center gap-2 py-2">
            <select class="select-lang" aria-label="Til" onchange="location.href=this.value">@foreach(['uz' => "O'zbekcha", 'ru' => 'Русский', 'en' => 'English'] as $code => $label)<option value="{{ route('locale', $code) }}" @selected(app()->getLocale() === $code)>{{ $label }}</option>@endforeach</select>
            <button type="button" data-season-toggle class="icon-btn on" aria-label="Fasl animatsiyasi"><x-icon name="snow" /></button>
            <button type="button" data-theme-toggle class="icon-btn" aria-label="{{ __('app.dark_mode') }}"><x-icon name="moon" /></button>
            @auth
                <a href="{{ route('profile') }}" class="btn"><x-icon name="user" /> <span class="hidden sm:inline">{{ auth()->user()->name }}</span></a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn">{{ __('app.logout') }}</button></form>
            @else
                <a href="{{ route('login') }}" class="btn btn-primary"><x-icon name="lock" /> {{ __('app.login') }}</a>
            @endauth
        </div>
    </div>
</header>

<main class="wrap flex-1 py-8">
    @include('partials.flash')
    @yield('content')
</main>

<footer class="py-5 text-center text-xs muted" style="border-top:1px solid var(--line)">© {{ date('Y') }} {{ \App\Models\Setting::get('site_name') }} · {{ __('app.sample_note') }}</footer>
<div id="season" aria-hidden="true"></div>
@include('partials.scripts')
@stack('scripts')
</body>
</html>
