@extends('layouts.app')
@section('title', __('app.login'))
@section('content')
<div class="card mx-auto mt-10 max-w-md p-7">
    <h1 class="h1 mb-1">{{ __('app.login') }}</h1>
    <p class="muted mb-5 text-sm">{{ __('app.login_sub') }}</p>
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <div><label class="label" for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="input"></div>
        <div><label class="label" for="password">{{ __('app.password') }}</label><input id="password" type="password" name="password" required autocomplete="current-password" class="input"></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" class="h-4 w-4"> {{ __('app.remember') }}</label>
        <button class="btn btn-primary w-full"><x-icon name="lock" /> {{ __('app.login') }}</button>
    </form>
</div>
@endsection
