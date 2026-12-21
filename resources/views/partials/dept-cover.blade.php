@if($department->image)
    <img src="{{ route('departments.cover', ['department' => $department, 'v' => $department->image]) }}" alt="{{ $department->name }}" loading="lazy" class="h-full w-full object-cover">
@else
    <div class="flex h-full w-full items-center justify-center text-5xl font-black text-white/80" style="background: linear-gradient(135deg, {{ $department->color }}, {{ $department->color }}99)">{{ $department->number }}</div>
@endif
