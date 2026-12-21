<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $department->name }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #111; margin: 24px; font-size: 13px; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #444; padding: 5px 8px; text-align: left; }
        th { background: #e5e7eb; }
        .meta { color: #555; margin-bottom: 8px; }
        .bar { margin-bottom: 14px; }
        @media print { .bar { display: none; } }
    </style>
</head>
<body>
@php $fmt = fn ($n) => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.') ?: '0'; @endphp
<div class="bar"><button onclick="window.print()">{{ __('app.print') }} / PDF</button></div>
<h1>{{ $department->number }}. {{ $department->name }}</h1>
<div class="meta">{{ now()->format('d.m.Y') }} · {{ __('app.quota') }}: {{ $fmt($quota['occupied']) }} / {{ $fmt($quota['quota']) }} · {{ __('app.st.'.$quota['status']) }}</div>

<table>
    <tr><th></th>@foreach($quota['positions'] as $pos => $p)<th>{{ __('app.pos.'.$pos) }}</th>@endforeach<th>{{ __('app.total') }}</th></tr>
    <tr><td>{{ __('app.quota') }}</td>@foreach($quota['positions'] as $p)<td>{{ $fmt($p['quota']) }}</td>@endforeach<td>{{ $fmt($quota['quota']) }}</td></tr>
    <tr><td>{{ __('app.occupied') }}</td>@foreach($quota['positions'] as $p)<td>{{ $fmt($p['occupied']) }}</td>@endforeach<td>{{ $fmt($quota['occupied']) }}</td></tr>
</table>

<table>
    <thead><tr><th>№</th><th>{{ __('app.col_name') }}</th><th>{{ __('app.col_position') }}</th><th>{{ __('app.col_employment') }}</th><th>{{ __('app.col_rate') }}</th><th>{{ __('app.col_degree') }}</th><th>{{ __('app.col_phone') }}</th></tr></thead>
    <tbody>
    @foreach($employees as $i => $e)
        <tr><td>{{ $i + 1 }}</td><td>{{ $e->full_name }}</td><td>{{ __('app.pos.'.$e->position) }}</td><td>{{ __('app.emp.'.$e->employment) }}</td><td>{{ $fmt($e->rate) }}</td><td>{{ $e->degree }}</td><td>{{ $e->phone }}</td></tr>
    @endforeach
    </tbody>
</table>
</body>
</html>
