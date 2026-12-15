@extends('layouts.app')

@section('title', 'Rekodi Ibada Mpya')

@section('breadcrumbs')
    <a href="{{ route('services.index') }}" class="hover:underline">Ibada</a> / Rekodi Ibada
@endsection

@section('content')
    <form method="POST" action="{{ route('services.store') }}" enctype="multipart/form-data" class="mx-auto max-w-5xl space-y-6">
        @csrf
        @include('services._form')
        <div class="flex justify-end gap-2">
            <a href="{{ route('services.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Ghairi</a>
            <button class="rounded-md bg-sky-500 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-600">Hifadhi Kumbukumbu ya Ibada</button>
        </div>
    </form>
@endsection
