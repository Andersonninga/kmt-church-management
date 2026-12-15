@extends('layouts.app')

@section('title', 'Hariri Ibada: '.$service->service_name)

@section('breadcrumbs')
    <a href="{{ route('services.index') }}" class="hover:underline">Ibada</a> /
    <a href="{{ route('services.show', $service) }}" class="hover:underline">{{ $service->service_name }}</a> / Hariri
@endsection

@section('content')
    <form method="POST" action="{{ route('services.update', $service) }}" enctype="multipart/form-data" class="mx-auto max-w-5xl space-y-6">
        @csrf @method('PUT')
        @include('services._form')
        <div class="flex justify-end gap-2">
            <a href="{{ route('services.show', $service) }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Ghairi</a>
            <button class="rounded-md bg-sky-500 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-600">Hifadhi Mabadiliko</button>
        </div>
    </form>
@endsection
