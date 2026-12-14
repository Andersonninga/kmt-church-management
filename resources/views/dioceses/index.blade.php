@extends('layouts.app')

@section('title', 'Usajili wa Dayosisi / Diocese Management')

@section('content')
    <x-card>
        <form method="GET" class="grid gap-3 md:grid-cols-5">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Tafuta jina, namba, wilaya, askofu…"
                   class="rounded-md border border-slate-300 px-3 py-2 text-sm md:col-span-2">
            <select name="region" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Mikoa yote</option>
                @foreach ($regions as $region)
                    <option value="{{ $region }}" @selected(request('region') === $region)>{{ $region }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Hali zote</option>
                <option value="active" @selected(request('status') === 'active')>Hai</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Zimezimwa</option>
            </select>
            <div class="flex gap-2">
                <button class="flex-1 rounded-md bg-slate-700 px-3 py-2 text-sm text-white">Chuja</button>
                @can('create', App\Models\Diocese::class)
                    <a href="{{ route('dioceses.create') }}" class="flex-1 rounded-md bg-sky-500 px-3 py-2 text-center text-sm font-semibold text-white hover:bg-sky-600">+ Sajili</a>
                @endcan
            </div>
        </form>
    </x-card>

    <x-card title="Dayosisi Zilizosajiliwa ({{ $dioceses->total() }})">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-3 py-2 hidden md:table-cell">Namba</th>
                    <th class="px-3 py-2">Jina la Dayosisi</th>
                    <th class="px-3 py-2">Mkoa / Wilaya</th>
                    <th class="px-3 py-2 hidden md:table-cell">Askofu / Kiongozi</th>
                    <th class="px-3 py-2 text-right hidden md:table-cell">Majimbo</th>
                    <th class="px-3 py-2 text-right hidden md:table-cell">Matawi</th>
                    <th class="px-3 py-2 hidden md:table-cell">Usajili</th>
                    <th class="px-3 py-2">Hali</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($dioceses as $d)
                    <tr class="hover:bg-slate-50">
                        <td class="px-3 py-2 font-mono text-xs hidden md:table-cell">{{ $d->code }}</td>
                        <td class="px-3 py-2"><a href="{{ route('dioceses.show', $d) }}" class="font-medium text-sky-700 hover:underline">{{ $d->name }}</a></td>
                        <td class="px-3 py-2">{{ $d->region }} / {{ $d->district }}</td>
                        <td class="px-3 py-2 hidden md:table-cell">{{ $d->leader_name ?: '—' }}</td>
                        <td class="px-3 py-2 text-right hidden md:table-cell">{{ $d->active_majimbo_count }} / {{ $d->majimbo_count }}</td>
                        <td class="px-3 py-2 text-right hidden md:table-cell">{{ $d->tawis_count }}</td>
                        <td class="px-3 py-2 hidden md:table-cell">{{ $d->registration_date?->format('d/m/Y') }}</td>
                        <td class="px-3 py-2"><x-status-badge :active="$d->is_active" /></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-3 py-6 text-center text-slate-500">Hakuna Dayosisi iliyopatikana.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $dioceses->links() }}</div>
    </x-card>
@endsection
