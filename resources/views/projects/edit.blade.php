@extends('layouts.app')

@section('title', 'Hariri Mradi: '.$project->name)

@section('breadcrumbs')
    <a href="{{ route('projects.index') }}" class="hover:underline">Miradi</a> /
    <a href="{{ route('projects.show', $project) }}" class="hover:underline">{{ $project->name }}</a> / Hariri
@endsection

@section('content')
    <form method="POST" action="{{ route('projects.update', $project) }}" class="mx-auto max-w-4xl space-y-6">
        @csrf @method('PUT')
        @include('projects._form')
        <div class="flex justify-end gap-2">
            <a href="{{ route('projects.show', $project) }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Ghairi</a>
            <button class="rounded-md bg-sky-500 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-600">Hifadhi Mabadiliko</button>
        </div>
    </form>
@endsection
