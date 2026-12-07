{{--
    Cascading organizational selector: Dayosisi → Jimbo → Tawi.
    Usage:  <x-org-selector level="tawi" :tawi="old('tawi_id')" />
    level = deepest level to show (diocese | jimbo | tawi).
    Submits diocese_id, jimbo_id, tawi_id. The backend ALWAYS re-validates scope.
--}}
@props([
    'level' => 'tawi',
    'diocese' => null,
    'jimbo' => null,
    'tawi' => null,
    'required' => true,
])
@php
    $config = [
        'level' => $level,
        'diocese' => old('diocese_id', $diocese),
        'jimbo' => old('jimbo_id', $jimbo),
        'tawi' => old('tawi_id', $tawi),
        'urls' => [
            'dioceses' => route('org.options.dioceses'),
            'majimbo' => route('org.options.majimbo', ['diocese' => '__ID__']),
            'tawis' => route('org.options.tawis', ['jimbo' => '__ID__']),
        ],
    ];
    $select = 'mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none disabled:bg-slate-100';
@endphp
<div x-data="orgSelector(@js($config))" {{ $attributes->merge(['class' => 'grid gap-4 md:grid-cols-3']) }}>
    <div>
        <label class="block text-sm font-medium text-slate-700">Dayosisi @if ($required)<span class="text-red-600">*</span>@endif</label>
        <select name="diocese_id" x-model="diocese" @change="loadMajimbo(true)" class="{{ $select }}" @if ($required) required @endif>
            <option value="">— Chagua Dayosisi —</option>
            <template x-for="d in dioceses" :key="d.id">
                <option :value="String(d.id)" :selected="String(d.id) === diocese" x-text="d.name + ' (' + d.code + ')'"></option>
            </template>
        </select>
        <p x-show="loading" class="mt-1 text-xs text-slate-400">Inapakia…</p>
    </div>

    @if (in_array($level, ['jimbo', 'tawi'], true))
        <div>
            <label class="block text-sm font-medium text-slate-700">Jimbo @if ($required)<span class="text-red-600">*</span>@endif</label>
            <select name="jimbo_id" x-model="jimbo" @change="loadTawis(true)" :disabled="!diocese" class="{{ $select }}" @if ($required) required @endif>
                <option value="">— Chagua Jimbo —</option>
                <template x-for="j in majimbo" :key="j.id">
                    <option :value="String(j.id)" :selected="String(j.id) === jimbo" x-text="j.name + ' (' + j.code + ')'"></option>
                </template>
            </select>
            <p x-show="diocese && !loading && majimbo.length === 0" class="mt-1 text-xs text-amber-600">Hakuna Jimbo linalotumika kwenye Dayosisi hii.</p>
        </div>
    @endif

    @if ($level === 'tawi')
        <div>
            <label class="block text-sm font-medium text-slate-700">Tawi @if ($required)<span class="text-red-600">*</span>@endif</label>
            <select name="tawi_id" x-model="tawi" :disabled="!jimbo" class="{{ $select }}" @if ($required) required @endif>
                <option value="">— Chagua Tawi —</option>
                <template x-for="t in tawis" :key="t.id">
                    <option :value="String(t.id)" :selected="String(t.id) === tawi" x-text="t.name + ' (' + t.code + ')'"></option>
                </template>
            </select>
            <p x-show="jimbo && !loading && tawis.length === 0" class="mt-1 text-xs text-amber-600">Hakuna Tawi linalotumika kwenye Jimbo hili.</p>
            @error('tawi_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
    @endif
</div>
