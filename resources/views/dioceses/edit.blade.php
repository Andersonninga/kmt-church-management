@extends('layouts.app')

@section('title', 'Hariri Dayosisi: '.$diocese->name)

@section('breadcrumbs')
    <a href="{{ route('dioceses.index') }}" class="hover:underline">Dayosisi</a> /
    <a href="{{ route('dioceses.show', $diocese) }}" class="hover:underline">{{ $diocese->name }}</a> / Hariri
@endsection

@section('content')
    <form method="POST" action="{{ route('dioceses.update', $diocese) }}" class="space-y-6">
        @csrf @method('PUT')
        <x-card title="Utambulisho wa Dayosisi">
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <span class="block text-sm font-medium text-slate-700">Namba ya Usajili</span>
                    <div class="mt-1 rounded-md bg-slate-100 px-3 py-2 font-mono text-sm">{{ $diocese->code }}</div>
                    <p class="mt-1 text-xs text-slate-500">Namba ya usajili ni ya kudumu.</p>
                </div>
                <x-field name="name" label="Jina Rasmi la Dayosisi" :value="$diocese->name" required />
                <x-field name="registration_date" type="date" label="Tarehe ya Usajili" :value="$diocese->registration_date" required />
            </div>
        </x-card>

        @include('org._common-fields', ['unit' => $diocese, 'leaderLabel' => 'Askofu / Kiongozi wa Dayosisi'])

        <div class="flex justify-end gap-2">
            <a href="{{ route('dioceses.show', $diocese) }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Ghairi</a>
            <button class="rounded-md bg-sky-500 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-600">Hifadhi Mabadiliko</button>
        </div>
    </form>
@endsection
