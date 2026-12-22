@use('App\Support\Fmt')
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.head')
    <title>@yield('title', \App\Models\Setting::get('site_name')) — {{ \App\Models\Setting::get('site_name') }}</title>
</head>
<body class="min-h-screen flex flex-col">
<header style="background: var(--card); border-bottom: 1px solid var(--line)" class="sticky top-0 z-30">
    <div class="wrap flex flex-wrap items-center gap-x-6 gap-y-2 py-3">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5"><span class="logo">K</span><span class="font-extrabold">{{ \App\Models\Setting::get('site_name') }}</span></a>
        <nav class="flex flex-wrap items-center gap-1">
            <a href="{{ route('home') }}" class="nav-link {{ request()->routeIs('home', 'departments.*', 'employees.*') ? 'on' : '' }}"><x-icon name="grid" /> {{ __('app.departments') }}</a>
            <a href="{{ route('stats') }}" class="nav-link {{ request()->routeIs('stats') ? 'on' : '' }}"><x-icon name="chart" /> {{ __('app.stats') }}</a>
            @auth
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin') }}" class="nav-link"><x-icon name="home" /> {{ __('app.admin_panel') }}</a>
                @elseif(auth()->user()->role === 'moderator')
                    <a href="{{ route('requests') }}" class="nav-link"><x-icon name="inbox" /> {{ __('app.requests_history') }}</a>
                @endif
            @endauth
        </nav>
        <div class="ml-auto flex items-center gap-2">
            <div class="seg">@foreach(['uz' => 'UZ', 'ru' => 'RU', 'en' => 'EN'] as $code => $label)<a href="{{ route('locale', $code) }}" class="{{ app()->getLocale() === $code ? 'on' : '' }}">{{ $label }}</a>@endforeach</div>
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

<main class="wrap flex-1 py-6">
    @include('partials.flash')
    @yield('content')
</main>

<footer class="py-6 text-center text-xs muted">© {{ date('Y') }} {{ \App\Models\Setting::get('site_name') }}</footer>
@include('partials.scripts')
@stack('scripts')
</body>
</html>
