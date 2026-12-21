@php
    $cls = [
        'under' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200',
        'full' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200',
        'over' => 'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-200',
    ][$status];
@endphp
<span class="inline-block whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $cls }}">{{ __('app.st.'.$status) }}</span>
