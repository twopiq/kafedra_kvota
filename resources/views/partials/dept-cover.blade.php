@if($department->image)
    <img src="{{ route('departments.cover', ['department' => $department, 'v' => $department->image]) }}" alt="{{ $department->name }}" loading="lazy" class="h-full w-full object-cover">
@endif
