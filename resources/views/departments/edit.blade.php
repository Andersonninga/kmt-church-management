@extends('layouts.app')

@section('title', 'Hariri Idara: '.$department->name)

@section('breadcrumbs')
    <a href="{{ route('departments.index') }}" class="hover:underline">Idara</a> /
    <a href="{{ route('departments.show', $department) }}" class="hover:underline">{{ $department->name }}</a> / Hariri
@endsection

@section('content')
    <form method="POST" action="{{ route('departments.update', $department) }}" class="mx-auto max-w-4xl space-y-6">
        @csrf @method('PUT')
        @include('departments._form')
        <div class="flex justify-end gap-2">
            <a href="{{ route('departments.show', $department) }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Ghairi</a>
            <button class="rounded-md bg-sky-500 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-600">Hifadhi Mabadiliko</button>
        </div>
    </form>
@endsection
