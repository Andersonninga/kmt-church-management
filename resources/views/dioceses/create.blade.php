@extends('layouts.app')

@section('title', 'Sajili Dayosisi Mpya')

@section('breadcrumbs')
    <a href="{{ route('dioceses.index') }}" class="hover:underline">Dayosisi</a> / Usajili Mpya
@endsection

@section('content')
    <form method="POST" action="{{ route('dioceses.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        <x-card title="Utambulisho wa Dayosisi">
            <div class="grid gap-4 md:grid-cols-3">
                <x-field name="code" label="Namba ya Usajili wa Dayosisi" :value="old('code')"
                         hint="Acha wazi ili mfumo utoe namba moja kwa moja (mf. {{ config('kmt.codes.diocese.prefix') }}001). Namba haiwezi kubadilishwa baadaye." />
                <x-field name="name" label="Jina Rasmi la Dayosisi" :value="$diocese->name" required class="md:col-span-1" />
                <x-field name="registration_date" type="date" label="Tarehe ya Usajili" :value="$diocese->registration_date" required />
            </div>
        </x-card>

        @include('org._common-fields', ['unit' => $diocese, 'leaderLabel' => 'Askofu / Kiongozi wa Dayosisi', 'withDocument' => true])

        <div class="flex justify-end gap-2">
            <a href="{{ route('dioceses.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Ghairi</a>
            <button class="rounded-md bg-sky-500 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-600">Sajili Dayosisi</button>
        </div>
    </form>
@endsection
