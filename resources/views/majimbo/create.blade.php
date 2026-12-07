@extends('layouts.app')

@section('title', 'Sajili Jimbo Jipya')

@section('breadcrumbs')
    <a href="{{ route('dioceses.show', $diocese) }}" class="hover:underline">{{ $diocese->name }}</a> / Majimbo / Usajili Mpya
@endsection

@section('content')
    <form method="POST" action="{{ route('dioceses.majimbo.store', $diocese) }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        <x-card title="Utambulisho wa Jimbo">
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <span class="block text-sm font-medium text-slate-700">Dayosisi Mzazi</span>
                    <div class="mt-1 rounded-md bg-sky-50 px-3 py-2 text-sm font-semibold text-sky-900">{{ $diocese->name }} <span class="font-mono text-xs">({{ $diocese->code }})</span></div>
                    <p class="mt-1 text-xs text-slate-500">Namba ya Jimbo itatolewa na mfumo moja kwa moja.</p>
                </div>
                <x-field name="name" label="Jina Rasmi la Jimbo" :value="$jimbo->name" required />
                <x-field name="registration_date" type="date" label="Tarehe ya Usajili" :value="$jimbo->registration_date" required />
            </div>
        </x-card>

        @include('org._common-fields', ['unit' => $jimbo, 'leaderLabel' => 'Kiongozi wa Jimbo', 'withDocument' => true])

        <div class="flex justify-end gap-2">
            <a href="{{ route('dioceses.show', $diocese) }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Ghairi</a>
            <button class="rounded-md bg-sky-500 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-600">Sajili Jimbo</button>
        </div>
    </form>
@endsection
