@props(['label', 'value', 'hint' => null, 'color' => 'emerald'])
@php
    $colors = [
        'emerald' => 'border-sky-500',
        'sky' => 'border-sky-500',
        'amber' => 'border-amber-500',
        'red' => 'border-red-500',
        'slate' => 'border-slate-400',
        'violet' => 'border-violet-500',
    ];
@endphp
<div class="rounded-lg border-l-4 {{ $colors[$color] ?? $colors['emerald'] }} bg-white p-4 shadow-sm">
    <div class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</div>
    <div class="mt-1 text-2xl font-bold text-slate-800">{{ $value }}</div>
    @if ($hint)
        <div class="mt-1 text-xs text-slate-500">{{ $hint }}</div>
    @endif
</div>
