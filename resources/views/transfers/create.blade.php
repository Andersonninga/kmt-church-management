@extends('layouts.app')

@section('title', 'Omba Uhamisho wa '.($type === 'jimbo' ? 'Jimbo' : 'Tawi'))

@section('content')
    <form method="POST" action="{{ route('transfers.store') }}" class="mx-auto max-w-3xl space-y-6">
        @csrf
        <input type="hidden" name="type" value="{{ $type }}">
        <input type="hidden" name="unit_id" value="{{ $unit->id }}">

        <x-card title="Ombi la Uhamisho">
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <span class="block text-xs text-slate-500">{{ $type === 'jimbo' ? 'Jimbo' : 'Tawi' }} linalohamishwa</span>
                    <div class="font-semibold">{{ $unit->name }} <span class="font-mono text-xs text-slate-500">({{ $unit->code }})</span></div>
                </div>
                <div>
                    <span class="block text-xs text-slate-500">Mzazi wa sasa ({{ $type === 'jimbo' ? 'Dayosisi' : 'Jimbo' }})</span>
                    <div class="font-semibold">{{ $currentParent?->name }}</div>
                    @if ($type === 'tawi')
                        <div class="text-xs text-slate-500">Dayosisi: {{ $currentParent?->diocese?->name }}</div>
                    @endif
                </div>

                <div class="md:col-span-2">
                    <label for="target_id" class="block text-sm font-medium text-slate-700">
                        {{ $type === 'jimbo' ? 'Dayosisi Mpya' : 'Jimbo Jipya' }} <span class="text-red-600">*</span>
                    </label>
                    <select id="target_id" name="target_id" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">— Chagua —</option>
                        @if ($type === 'jimbo')
                            @foreach ($targets as $d)
                                <option value="{{ $d->id }}" @selected((string) old('target_id') === (string) $d->id)>{{ $d->name }} ({{ $d->code }})</option>
                            @endforeach
                        @else
                            @foreach ($targets as $dioceseName => $group)
                                <optgroup label="Dayosisi: {{ $dioceseName }}">
                                    @foreach ($group as $j)
                                        <option value="{{ $j->id }}" @selected((string) old('target_id') === (string) $j->id)>{{ $j->name }} ({{ $j->code }})</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        @endif
                    </select>
                    @if ($type === 'tawi')
                        <p class="mt-1 text-xs text-slate-500">Uhamisho ndani ya Dayosisi moja huidhinishwa na Msimamizi wa Dayosisi; kwenda Dayosisi nyingine huidhinishwa na Utawala wa Taifa (KMT).</p>
                    @else
                        <p class="mt-1 text-xs text-slate-500">Uhamisho wa Jimbo huidhinishwa na Utawala wa Taifa (KMT). Matawi yote ya Jimbo yatahamia pamoja nalo.</p>
                    @endif
                </div>

                <div class="md:col-span-2">
                    <x-field name="reason" type="textarea" label="Sababu ya Uhamisho" required rows="4" />
                </div>
            </div>
        </x-card>

        <div class="flex justify-end gap-2">
            <a href="{{ url()->previous() }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Ghairi</a>
            <button class="rounded-md bg-amber-600 px-5 py-2 text-sm font-semibold text-white hover:bg-amber-700">Wasilisha Ombi</button>
        </div>
    </form>
@endsection
