@extends('layouts.app')

@section('title', 'Watumiaji na Mamlaka / Users & Assignments')

@section('content')
    <x-card>
        <form method="GET" class="flex flex-wrap gap-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Tafuta jina au barua pepe" class="flex-1 rounded-md border border-slate-300 px-3 py-2 text-sm">
            <select name="role" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Majukumu yote</option>
                @foreach (App\Enums\UserRole::cases() as $role)
                    <option value="{{ $role->value }}" @selected(request('role') === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </select>
            <button class="rounded-md bg-slate-700 px-4 py-2 text-sm text-white">Chuja</button>
            @can('create', App\Models\User::class)
                <a href="{{ route('users.create') }}" class="rounded-md bg-sky-500 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-600">+ Mtumiaji Mpya</a>
            @endcan
        </form>
    </x-card>

    <x-card title="Watumiaji ({{ $users->total() }})">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr><th class="px-3 py-2">Jina</th><th class="px-3 py-2">Barua pepe</th><th class="px-3 py-2">Jukumu</th><th class="px-3 py-2">Kitengo</th><th class="px-3 py-2">Hali</th><th class="px-3 py-2"></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($users as $u)
                    <tr>
                        <td class="px-3 py-2 font-medium">{{ $u->name }}</td>
                        <td class="px-3 py-2">{{ $u->email }}</td>
                        <td class="px-3 py-2 text-xs">{{ $u->role->label() }}</td>
                        <td class="px-3 py-2">{{ $u->assignmentLabel() }}</td>
                        <td class="px-3 py-2"><x-status-badge :active="$u->is_active" /></td>
                        <td class="px-3 py-2 text-right">
                            @can('update', $u)
                                <a href="{{ route('users.edit', $u) }}" class="text-xs text-sky-600 hover:underline">Hariri</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-3 py-6 text-center text-slate-500">Hakuna watumiaji.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $users->links() }}</div>
    </x-card>
@endsection
