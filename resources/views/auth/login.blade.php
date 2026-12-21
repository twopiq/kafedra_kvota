@extends('layouts.app')
@section('title', __('app.login'))
@section('content')
<div class="mx-auto mt-10 max-w-sm rounded-xl bg-white p-6 shadow dark:bg-slate-800">
    <h1 class="mb-4 text-xl font-bold">{{ __('app.login') }}</h1>
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <label class="block text-sm">Email
            <input type="email" name="email" value="{{ old('email') }}" required autofocus class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 dark:border-slate-600 dark:bg-slate-900">
        </label>
        <label class="block text-sm">{{ __('app.password') }}
            <input type="password" name="password" required class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 dark:border-slate-600 dark:bg-slate-900">
        </label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember"> {{ __('app.remember') }}</label>
        <button class="w-full rounded-md bg-blue-600 py-2 font-medium text-white hover:bg-blue-700">{{ __('app.login') }}</button>
    </form>
</div>
@endsection
