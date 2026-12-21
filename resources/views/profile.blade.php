@extends('layouts.app')
@section('title', __('app.profile'))
@section('content')
<div class="mx-auto max-w-lg rounded-xl bg-white p-6 shadow dark:bg-slate-800">
    <h1 class="mb-1 text-xl font-bold">{{ __('app.profile') }}</h1>
    <p class="mb-4 text-sm text-slate-500">{{ $user->email }} · {{ __('app.role.'.$user->role) }}@if($user->department) · {{ $user->department->number }}. {{ $user->department->name }}@endif</p>
    <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
        @csrf @method('PUT')
        @php $in = 'mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 dark:border-slate-600 dark:bg-slate-900'; @endphp
        <label class="block text-sm">{{ __('app.full_name') }}<input name="name" value="{{ old('name', $user->name) }}" required class="{{ $in }}"></label>
        <hr class="border-slate-200 dark:border-slate-700">
        <p class="text-xs text-slate-500">{{ __('app.password_hint') }}</p>
        <label class="block text-sm">{{ __('app.current_password') }}<input type="password" name="current_password" class="{{ $in }}"></label>
        <label class="block text-sm">{{ __('app.new_password') }}<input type="password" name="password" class="{{ $in }}"></label>
        <label class="block text-sm">{{ __('app.repeat_password') }}<input type="password" name="password_confirmation" class="{{ $in }}"></label>
        <button class="rounded-md bg-blue-600 px-5 py-2 font-medium text-white hover:bg-blue-700">{{ __('app.save') }}</button>
    </form>
</div>
@endsection
