@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null, 'list' => null])
@php
    $raw = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value;
    $current = old($name, $raw);
    $base = 'mt-1 w-full rounded-md border px-3 py-2 text-sm focus:border-sky-500 focus:outline-none '
        .($errors->has($name) ? 'border-red-400' : 'border-slate-300');
@endphp
<div>
    <label for="{{ $name }}" class="block text-sm font-medium text-slate-700">
        {{ $label }} @if ($required)<span class="text-red-600">*</span>@endif
    </label>
    @if ($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" rows="2" @if ($required) required @endif {{ $attributes->merge(['class' => $base]) }}>{{ $current }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $current }}"
               @if ($list) list="{{ $list }}" @endif
               @if ($required) required @endif
               {{ $attributes->merge(['class' => $base]) }}>
    @endif
    @if ($hint)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>
