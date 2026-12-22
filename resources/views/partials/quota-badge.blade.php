@php $cls = ['under' => 'chip-warn', 'full' => 'chip-ok', 'over' => 'chip-bad'][$status]; @endphp
<span class="chip {{ $cls }}">{{ !empty($short) ? __('app.st_s.'.$status) : __('app.st.'.$status) }}</span>
