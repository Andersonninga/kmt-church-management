@props(['active' => true])
@if ($active)
    <span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full bg-sky-100 px-2 py-0.5 text-xs font-medium text-sky-700']) }}>Hai (Active)</span>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-800']) }}>Imezimwa (Inactive)</span>
@endif
