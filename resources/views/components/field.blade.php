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
    @elseif ($type === 'password')
        @php
            $pwdClass = 'w-full rounded-md border px-3 py-2 pr-10 text-sm focus:border-sky-500 focus:outline-none '
                .($errors->has($name) ? 'border-red-400' : 'border-slate-300');
        @endphp
        <div class="kmt-password-wrap relative mt-1">
            <input id="{{ $name }}" name="{{ $name }}" type="password" value="{{ $current }}"
                   @if ($list) list="{{ $list }}" @endif
                   @if ($required) required @endif
                   {{ $attributes->merge(['class' => $pwdClass]) }}>
            <button type="button" onclick="togglePasswordVisibility(this)" aria-label="Onyesha au ficha nenosiri" aria-pressed="false"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-slate-700">
                <svg class="eye-open h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z"/>
                    <circle cx="12" cy="12" r="3"/>
                </svg>
                <svg class="eye-closed hidden h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.584 10.587A3 3 0 0 0 14.413 14.416M9.878 5.08A9.956 9.956 0 0 1 12 5c4.478 0 8.268 2.943 9.542 7a9.978 9.978 0 0 1-4.132 5.146M6.228 6.228A9.97 9.97 0 0 0 2.458 12c1.274 4.057 5.065 7 9.542 7 1.44 0 2.81-.306 4.048-.855"/>
                </svg>
            </button>
        </div>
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
