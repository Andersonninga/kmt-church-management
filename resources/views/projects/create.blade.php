@extends('layouts.app')

@section('title', 'Sajili Mradi Mpya')

@section('breadcrumbs')
    <a href="{{ route('projects.index') }}" class="hover:underline">Miradi</a> / Sajili Mradi
@endsection

@section('content')
    <form method="POST" action="{{ route('projects.store') }}" class="mx-auto max-w-4xl space-y-6">
        @csrf
        @include('projects._form')
        <div class="flex justify-end gap-2">
            <a href="{{ route('projects.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Ghairi</a>
            <button class="rounded-md bg-sky-500 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-600">Hifadhi Mradi</button>
        </div>
    </form>
@endsection
