@extends('layouts.app')

@section('title', 'Hariri Mtumiaji: '.$user->name)

@section('content')
    <form method="POST" action="{{ route('users.update', $user) }}" class="mx-auto max-w-4xl space-y-6">
        @csrf @method('PUT')
        @include('users._form')
        <div class="flex justify-end gap-2">
            <a href="{{ route('users.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Ghairi</a>
            <button class="rounded-md bg-sky-500 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-600">Hifadhi</button>
        </div>
    </form>
@endsection
