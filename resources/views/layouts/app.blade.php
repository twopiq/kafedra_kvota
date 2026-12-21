<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('app.site_name')) — {{ __('app.site_name') }}</title>
    <script>
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
        tailwind = { config: { darkMode: 'class' } };
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    @stack('head')
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 dark:bg-slate-900 dark:text-slate-100">
<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur dark:border-slate-700 dark:bg-slate-800/90">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-5 gap-y-2 px-4 py-3">
        <a href="{{ route('home') }}" class="text-lg font-bold text-blue-700 dark:text-blue-400">{{ __('app.site_name') }}</a>
        <nav class="flex flex-wrap items-center gap-4 text-sm font-medium">
            <a href="{{ route('home') }}" class="hover:text-blue-600">{{ __('app.departments') }}</a>
            <a href="{{ route('stats') }}" class="hover:text-blue-600">{{ __('app.stats') }}</a>
            @auth
                <a href="{{ route('export.all') }}" class="hover:text-blue-600">{{ __('app.export_all') }}</a>
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('users.index') }}" class="hover:text-blue-600">{{ __('app.users') }}</a>
                @endif
            @endauth
        </nav>
        <div class="ml-auto flex items-center gap-3 text-sm">
            <div class="flex overflow-hidden rounded-md border border-slate-300 dark:border-slate-600">
                @foreach(['uz' => 'UZ', 'ru' => 'RU', 'en' => 'EN'] as $code => $label)
                    <a href="{{ route('locale', $code) }}" class="px-2 py-1 {{ app()->getLocale() === $code ? 'bg-blue-600 text-white' : 'hover:bg-slate-100 dark:hover:bg-slate-700' }}">{{ $label }}</a>
                @endforeach
            </div>
            <button type="button" id="themeBtn" class="rounded-md border border-slate-300 px-2 py-1 hover:bg-slate-100 dark:border-slate-600 dark:hover:bg-slate-700" title="{{ __('app.dark_mode') }}">◐</button>
            @auth
                <a href="{{ route('profile') }}" class="font-medium hover:text-blue-600">{{ auth()->user()->name }}
                    <span class="text-xs text-slate-500 dark:text-slate-400">({{ __('app.role.'.auth()->user()->role) }})</span></a>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="rounded-md bg-slate-200 px-3 py-1 hover:bg-slate-300 dark:bg-slate-700 dark:hover:bg-slate-600">{{ __('app.logout') }}</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="rounded-md bg-blue-600 px-3 py-1 font-medium text-white hover:bg-blue-700">{{ __('app.login') }}</a>
            @endauth
        </div>
    </div>
</header>

<main class="mx-auto max-w-7xl px-4 py-6">
    @if(session('ok'))
        <div class="mb-4 rounded-md border border-emerald-300 bg-emerald-50 px-4 py-2 text-emerald-800 dark:border-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-200">{{ session('ok') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 rounded-md border border-red-300 bg-red-50 px-4 py-2 text-red-800 dark:border-red-700 dark:bg-red-900/40 dark:text-red-200">
            <ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</main>

<footer class="py-6 text-center text-xs text-slate-500">© {{ date('Y') }} {{ __('app.site_name') }}</footer>

<script>
    document.getElementById('themeBtn').addEventListener('click', () => {
        const dark = document.documentElement.classList.toggle('dark');
        localStorage.theme = dark ? 'dark' : 'light';
    });
    function openModal(id) { document.getElementById(id).classList.remove('hidden'); document.getElementById(id).classList.add('flex'); }
    function closeModal(id) { document.getElementById(id).classList.add('hidden'); document.getElementById(id).classList.remove('flex'); }
</script>
@stack('scripts')
</body>
</html>
