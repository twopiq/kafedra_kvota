@extends('layouts.app')
@section('title', __('app.profile'))
@section('content')
<div class="card mx-auto mt-4 max-w-lg p-7">
    <h1 class="h2">{{ __('app.profile') }}</h1>
    <p class="muted mb-5 mt-1 text-sm">{{ $user->email }} · {{ __('app.role.'.$user->role) }}@if($user->department) · {{ $user->department->number }}. {{ $user->department->name }}@endif</p>
    <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
        @csrf @method('PUT')
        <div><label class="label">{{ __('app.full_name') }}</label><input name="name" value="{{ old('name', $user->name) }}" required class="input"></div>
        <hr style="border-color:var(--line)">
        <p class="field-hint">{{ __('app.password_hint') }}</p>
        <div><label class="label">{{ __('app.current_password') }}</label><input type="password" name="current_password" autocomplete="current-password" class="input"></div>
        <div><label class="label">{{ __('app.new_password') }}</label><input type="password" name="password" autocomplete="new-password" class="input"></div>
        <div><label class="label">{{ __('app.repeat_password') }}</label><input type="password" name="password_confirmation" autocomplete="new-password" class="input"></div>
        <button class="btn btn-primary"><x-icon name="check" /> {{ __('app.save') }}</button>
    </form>
</div>
@endsection
