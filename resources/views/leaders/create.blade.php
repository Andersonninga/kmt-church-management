@extends('layouts.app')

@section('title', 'Ongeza Kiongozi Mpya')

@section('breadcrumbs')
    <a href="{{ route('leaders.index') }}" class="hover:underline">Viongozi</a> / Ongeza Kiongozi
@endsection

@section('content')
    <form method="POST" action="{{ route('leaders.store') }}" class="mx-auto max-w-4xl space-y-6">
        @csrf
        @include('leaders._form')
        <div class="flex justify-end gap-2">
            <a href="{{ route('leaders.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Ghairi</a>
            <button class="rounded-md bg-sky-500 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-600">Hifadhi Kiongozi</button>
        </div>
    </form>
@endsection
