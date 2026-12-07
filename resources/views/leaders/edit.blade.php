@extends('layouts.app')

@section('title', 'Hariri Kiongozi: '.$leader->full_name)

@section('breadcrumbs')
    <a href="{{ route('leaders.index') }}" class="hover:underline">Viongozi</a> /
    <a href="{{ route('leaders.show', $leader) }}" class="hover:underline">{{ $leader->full_name }}</a> / Hariri
@endsection

@section('content')
    <form method="POST" action="{{ route('leaders.update', $leader) }}" class="mx-auto max-w-4xl space-y-6">
        @csrf @method('PUT')
        @include('leaders._form')
        <div class="flex justify-end gap-2">
            <a href="{{ route('leaders.show', $leader) }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Ghairi</a>
            <button class="rounded-md bg-sky-500 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-600">Hifadhi Mabadiliko</button>
        </div>
    </form>
@endsection
