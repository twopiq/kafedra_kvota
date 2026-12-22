@if(session('ok'))<div class="alert alert-ok mb-4">{{ session('ok') }}</div>@endif
@if(session('warn'))<div class="alert alert-warn mb-4">{{ session('warn') }}</div>@endif
@auth
    @if(auth()->user()->isAdmin() && (\Illuminate\Support\Facades\Hash::check('Admin2026!', auth()->user()->password) || \Illuminate\Support\Facades\Hash::check('Kafedra2026!', auth()->user()->password)))
        <div class="alert alert-bad mb-4">{{ __('app.default_password_warning') }} <a class="underline" href="{{ route('profile') }}">{{ __('app.profile') }}</a></div>
    @endif
@endauth
@if($errors->any())
    <div class="alert alert-bad mb-4"><ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif
