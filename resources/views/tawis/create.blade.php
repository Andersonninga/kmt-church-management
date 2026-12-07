@extends('layouts.app')

@section('title', 'Sajili Tawi Jipya')

@section('breadcrumbs')
    {{ $jimbo->diocese?->name }} / <a href="{{ route('majimbo.show', $jimbo) }}" class="hover:underline">{{ $jimbo->name }}</a> / Matawi / Usajili Mpya
@endsection

@section('content')
    <form method="POST" action="{{ route('majimbo.tawis.store', $jimbo) }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        <x-card title="Utambulisho wa Tawi">
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <span class="block text-sm font-medium text-slate-700">Jimbo Mzazi / Dayosisi</span>
                    <div class="mt-1 rounded-md bg-sky-50 px-3 py-2 text-sm font-semibold text-sky-900">
                        {{ $jimbo->name }} <span class="font-mono text-xs">({{ $jimbo->code }})</span>
                        <div class="text-xs font-normal">Dayosisi: {{ $jimbo->diocese?->name }}</div>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Namba ya usajili wa Tawi itatolewa na mfumo moja kwa moja.</p>
                </div>
                <x-field name="name" label="Jina Rasmi la Tawi" :value="$tawi->name" required />
                <x-field name="registration_date" type="date" label="Tarehe ya Usajili" :value="$tawi->registration_date" required />
            </div>
        </x-card>

        @include('org._common-fields', ['unit' => $tawi, 'leaderLabel' => 'Mchungaji / Kiongozi wa Tawi', 'withDocument' => true])

        <div class="flex justify-end gap-2">
            <a href="{{ route('majimbo.show', $jimbo) }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Ghairi</a>
            <button class="rounded-md bg-sky-500 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-600">Sajili Tawi</button>
        </div>
    </form>
@endsection
