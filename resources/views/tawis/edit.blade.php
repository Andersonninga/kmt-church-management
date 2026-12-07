@extends('layouts.app')

@section('title', 'Hariri Tawi: '.$tawi->name)

@section('breadcrumbs')
    {{ $tawi->jimbo?->diocese?->name }} / {{ $tawi->jimbo?->name }} /
    <a href="{{ route('tawis.show', $tawi) }}" class="hover:underline">{{ $tawi->name }}</a> / Hariri
@endsection

@section('content')
    <form method="POST" action="{{ route('tawis.update', $tawi) }}" class="space-y-6">
        @csrf @method('PUT')
        <x-card title="Utambulisho wa Tawi">
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <span class="block text-sm font-medium text-slate-700">Namba / Jimbo</span>
                    <div class="mt-1 rounded-md bg-slate-100 px-3 py-2 text-sm"><span class="font-mono">{{ $tawi->code }}</span> · {{ $tawi->jimbo?->name }}</div>
                    <p class="mt-1 text-xs text-slate-500">Kubadilisha Jimbo tumia mfumo wa Uhamisho.</p>
                </div>
                <x-field name="name" label="Jina Rasmi la Tawi" :value="$tawi->name" required />
                <x-field name="registration_date" type="date" label="Tarehe ya Usajili" :value="$tawi->registration_date" required />
            </div>
        </x-card>

        @include('org._common-fields', ['unit' => $tawi, 'leaderLabel' => 'Mchungaji / Kiongozi wa Tawi'])

        <div class="flex justify-end gap-2">
            <a href="{{ route('tawis.show', $tawi) }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Ghairi</a>
            <button class="rounded-md bg-sky-500 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-600">Hifadhi Mabadiliko</button>
        </div>
    </form>
@endsection
