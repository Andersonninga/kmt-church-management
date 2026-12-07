@extends('layouts.app')

@section('title', 'Ongeza Idara Mpya')

@section('breadcrumbs')
    <a href="{{ route('departments.index') }}" class="hover:underline">Idara</a> / Ongeza Idara
@endsection

@section('content')
    <form method="POST" action="{{ route('departments.store') }}" class="mx-auto max-w-4xl space-y-6">
        @csrf
        @include('departments._form')
        <div class="flex justify-end gap-2">
            <a href="{{ route('departments.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Ghairi</a>
            <button class="rounded-md bg-sky-500 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-600">Hifadhi Idara</button>
        </div>
    </form>
@endsection
