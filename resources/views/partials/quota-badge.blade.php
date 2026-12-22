@php $cls = ['under' => 'chip-warn', 'full' => 'chip-ok', 'over' => 'chip-bad'][$status]; @endphp
<span class="chip {{ $cls }}">{{ __('app.st.'.$status) }}</span>
