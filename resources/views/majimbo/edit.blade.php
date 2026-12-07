@extends('layouts.app')

@section('title', 'Hariri Jimbo: '.$jimbo->name)

@section('breadcrumbs')
    <a href="{{ route('dioceses.show', $jimbo->diocese_id) }}" class="hover:underline">{{ $jimbo->diocese?->name }}</a> /
    <a href="{{ route('majimbo.show', $jimbo) }}" class="hover:underline">{{ $jimbo->name }}</a> / Hariri
@endsection

@section('content')
    <form method="POST" action="{{ route('majimbo.update', $jimbo) }}" class="space-y-6">
        @csrf @method('PUT')
        <x-card title="Utambulisho wa Jimbo">
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <span class="block text-sm font-medium text-slate-700">Namba / Dayosisi</span>
                    <div class="mt-1 rounded-md bg-slate-100 px-3 py-2 text-sm"><span class="font-mono">{{ $jimbo->code }}</span> · {{ $jimbo->diocese?->name }}</div>
                    <p class="mt-1 text-xs text-slate-500">Kubadilisha Dayosisi tumia mfumo wa Uhamisho.</p>
                </div>
                <x-field name="name" label="Jina Rasmi la Jimbo" :value="$jimbo->name" required />
                <x-field name="registration_date" type="date" label="Tarehe ya Usajili" :value="$jimbo->registration_date" required />
            </div>
        </x-card>

        @include('org._common-fields', ['unit' => $jimbo, 'leaderLabel' => 'Kiongozi wa Jimbo'])

        <div class="flex justify-end gap-2">
            <a href="{{ route('majimbo.show', $jimbo) }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Ghairi</a>
            <button class="rounded-md bg-sky-500 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-600">Hifadhi Mabadiliko</button>
        </div>
    </form>
@endsection
