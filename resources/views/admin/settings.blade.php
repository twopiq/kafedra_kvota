@extends('layouts.admin')
@section('title', __('app.settings'))
@section('subtitle', __('app.settings_sub'))
@section('actions')<button form="settingsForm" class="btn btn-primary"><x-icon name="check" /> {{ __('app.save_changes') }}</button>@endsection
@section('content')
@php
    $toggle = fn ($name, $title, $sub, $on, $disabled = false) => compact('name', 'title', 'sub', 'on', 'disabled');
    $years = $s['academic_year'];
@endphp
<form id="settingsForm" method="POST" action="{{ route('settings.update') }}" class="grid items-start gap-5 lg:grid-cols-2">@csrf @method('PUT')
    <section class="card card-pad space-y-4">
        <h2 class="h2">{{ __('app.general') }}</h2>
        <div><label class="label" for="site_name">{{ __('app.site_name') }}</label><input id="site_name" name="site_name" value="{{ old('site_name', $s['site_name']) }}" required maxlength="60" class="input"></div>
        <div><label class="label" for="academic_year">{{ __('app.current_year') }}</label><input id="academic_year" name="academic_year" value="{{ old('academic_year', $years) }}" required pattern="\d{4}-\d{4}" placeholder="2026-2027" class="input"></div>
        <div><label class="label">{{ __('app.main_language') }}</label><input class="input" value="O'zbekcha" disabled></div>
    </section>

    <section class="card card-pad">
        <h2 class="h2">{{ __('app.security') }}</h2>
        @foreach([
            ['login_lockout', __('app.lockout'), __('app.lockout_sub'), $s['login_lockout'] === '1', false],
            ['two_factor', __('app.two_factor'), __('app.coming_soon'), false, true],
        ] as [$name, $title, $sub, $on, $dis])
            <div class="row-line flex items-center justify-between gap-4 py-3"><div><div class="font-semibold">{{ $title }}</div><div class="muted text-xs">{{ $sub }}</div></div>
                <label class="toggle"><input type="checkbox" name="{{ $name }}" value="1" @checked($on) @disabled($dis) aria-label="{{ $title }}"><span></span></label></div>
        @endforeach
        <div class="row-line py-3"><label class="label">{{ __('app.session_minutes') }}</label><input class="input" value="{{ config('session.lifetime') }}" disabled><p class="field-hint">{{ __('app.session_hint') }}</p></div>
        <a href="{{ route('profile') }}" class="btn w-full"><x-icon name="lock" /> {{ __('app.change_password') }}</a>
    </section>

    <section class="card card-pad">
        <h2 class="h2">{{ __('app.notifications') }}</h2>
        @foreach([[__('app.n_server'), 'Email / Telegram'], [__('app.n_backup'), __('app.n_instant')], [__('app.n_request'), __('app.n_admin')]] as [$t, $sub])
            <div class="row-line flex items-center justify-between gap-4 py-3"><div><div class="font-semibold">{{ $t }}</div><div class="muted text-xs">{{ $sub }}</div></div><label class="toggle"><input type="checkbox" disabled aria-label="{{ $t }}"><span></span></label></div>
        @endforeach
        <p class="field-hint mt-2">{{ __('app.notif_note') }}</p>
    </section>

    <section class="card card-pad">
        <h2 class="h2">{{ __('app.quota_rules') }}</h2>
        @foreach([
            ['warn_overflow', __('app.warn_overflow'), __('app.warn_overflow_sub'), $s['warn_overflow'] === '1'],
            ['include_hourly', __('app.include_hourly'), __('app.now_state', ['v' => $s['include_hourly'] === '1' ? __('app.included') : __('app.excluded')]), $s['include_hourly'] === '1'],
        ] as [$name, $title, $sub, $on])
            <div class="row-line flex items-center justify-between gap-4 py-3"><div><div class="font-semibold">{{ $title }}</div><div class="muted text-xs">{{ $sub }}</div></div>
                <label class="toggle"><input type="checkbox" name="{{ $name }}" value="1" @checked($on) aria-label="{{ $title }}"><span></span></label></div>
        @endforeach
        <p class="field-hint mt-2">{{ __('app.quota_note') }}</p>
    </section>
</form>

<section class="card card-pad mt-5">
    <h2 class="h2">{{ __('app.demo_data') }}</h2>
    <p class="muted mt-1 text-sm">{{ __('app.demo_hint', ['n' => $demoCount]) }}</p>
    @if($demoCount)
        <form method="POST" action="{{ route('settings.clear-demo') }}" class="mt-3" onsubmit="return confirm('{{ __('app.demo_confirm') }}')">@csrf<button class="btn btn-danger"><x-icon name="x" /> {{ __('app.demo_clear') }}</button></form>
    @endif
</section>
@endsection
