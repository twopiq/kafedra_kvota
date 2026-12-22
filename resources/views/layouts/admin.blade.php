@use('App\Support\Fmt')
@php
    $u = auth()->user();
    $isAdmin = $u->isAdmin();
    $nav = [
        __('app.nav_manage') => array_filter([
            $isAdmin ? ['admin', 'home', __('app.admin_panel'), route('admin')] : null,
            ['requests', 'inbox', __('app.requests_history'), route('requests')],
            $isAdmin ? ['users.index', 'users', __('app.users'), route('users.index')] : null,
        ]),
        ...($isAdmin ? [__('app.nav_system') => [
            ['server', 'server', __('app.server_status'), route('server')],
            ['backups', 'database', __('app.backups'), route('backups')],
            ['audit', 'list', __('app.audit'), route('audit')],
            ['settings', 'sun', __('app.settings'), route('settings')],
        ]] : []),
        __('app.nav_site') => [
            ['home', 'grid', __('app.departments'), route('home')],
            ['stats', 'chart', __('app.stats'), route('stats')],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.head')
    <title>@yield('title') — {{ \App\Models\Setting::get('site_name') }}</title>
</head>
<body>
<div class="flex min-h-screen">
    <aside id="side" class="side fixed inset-y-0 left-0 z-50 -translate-x-full overflow-y-auto transition-transform lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
        <div class="flex items-center justify-between px-2 pb-2 pt-1">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5"><span class="logo">KX</span><span class="font-semibold">{{ \App\Models\Setting::get('site_name') }}</span></a>
            <button type="button" class="lg:hidden" onclick="document.getElementById('side').classList.add('-translate-x-full')" aria-label="close"><x-icon name="x" /></button>
        </div>
        @foreach($nav as $group => $items)
            <div class="side-h">{{ $group }}</div>
            @foreach($items as [$route, $icon, $label, $url])
                <a href="{{ $url }}" class="item {{ request()->routeIs($route) ? 'on' : '' }}"><x-icon name="{{ $icon }}" size="20" /> {{ $label }}</a>
            @endforeach
        @endforeach
        <div class="mt-auto flex items-end justify-between gap-2 px-2 pb-1 pt-6 text-sm" style="border-top:1px solid var(--line)">
            <div><div class="font-semibold">{{ $u->name }}</div>
            <form method="POST" action="{{ route('logout') }}" class="text-xs muted">{{ __('app.role.'.$u->role) }} · @csrf<button class="underline" style="color:var(--brand)">{{ __('app.logout') }}</button></form></div>
            <div class="flex gap-1"><button type="button" data-season-toggle class="icon-btn on" aria-label="Fasl"><x-icon name="snow" /></button><button type="button" data-theme-toggle class="icon-btn" aria-label="{{ __('app.dark_mode') }}"><x-icon name="moon" /></button></div>
        </div>
    </aside>

    <div class="min-w-0 flex-1">
        <div class="flex items-center gap-3 p-4 lg:hidden" style="background: var(--card); border-bottom: 1px solid var(--line)">
            <button type="button" class="icon-btn" onclick="document.getElementById('side').classList.remove('-translate-x-full')" aria-label="menu"><x-icon name="menu" /></button>
            <span class="font-semibold">@yield('title')</span>
        </div>
        <main class="mx-auto w-full max-w-[1200px] px-4 py-6 sm:px-8 sm:py-8">
            <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="h1 hidden lg:block">@yield('title')</h1>
                    <p class="muted mt-1 text-sm">@yield('subtitle')</p>
                </div>
                <div class="flex flex-wrap gap-2">@yield('actions')</div>
            </div>
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
<div id="season" aria-hidden="true"></div>
@include('partials.scripts')
@stack('scripts')
</body>
</html>
