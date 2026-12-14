@extends('layouts.app')

@section('title', 'Majimbo')

@section('content')
    <x-card>
        <form method="GET" class="grid gap-3 md:grid-cols-5">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Tafuta jina, namba, wilaya, kiongozi…"
                   class="rounded-md border border-slate-300 px-3 py-2 text-sm md:col-span-2">
            <select name="diocese_id" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Dayosisi zote</option>
                @foreach ($dioceses as $d)
                    <option value="{{ $d->id }}" @selected((string) request('diocese_id') === (string) $d->id)>{{ $d->name }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Hali zote</option>
                <option value="active" @selected(request('status') === 'active')>Hai</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Yamezimwa</option>
            </select>
            <button class="rounded-md bg-slate-700 px-3 py-2 text-sm text-white">Chuja</button>
        </form>
        <p class="mt-3 text-xs text-slate-500">Kusajili Jimbo jipya, fungua Dayosisi husika kisha bofya “+ Sajili Jimbo”. Kila Jimbo lazima liwe chini ya Dayosisi moja iliyosajiliwa.</p>
    </x-card>

    <x-card title="Majimbo ({{ $majimbo->total() }})">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-3 py-2 hidden md:table-cell">Namba</th><th class="px-3 py-2">Jimbo</th><th class="px-3 py-2">Dayosisi</th>
                    <th class="px-3 py-2 hidden md:table-cell">Mkoa / Wilaya</th><th class="px-3 py-2 hidden md:table-cell">Kiongozi</th>
                    <th class="px-3 py-2 text-right hidden md:table-cell">Matawi (hai/jumla)</th><th class="px-3 py-2">Hali</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($majimbo as $j)
                    <tr class="hover:bg-slate-50">
                        <td class="px-3 py-2 font-mono text-xs hidden md:table-cell">{{ $j->code }}</td>
                        <td class="px-3 py-2"><a href="{{ route('majimbo.show', $j) }}" class="font-medium text-sky-700 hover:underline">{{ $j->name }}</a></td>
                        <td class="px-3 py-2">{{ $j->diocese?->name }}</td>
                        <td class="px-3 py-2 hidden md:table-cell">{{ $j->region }} / {{ $j->district }}</td>
                        <td class="px-3 py-2 hidden md:table-cell">{{ $j->leader_name ?: '—' }}</td>
                        <td class="px-3 py-2 text-right hidden md:table-cell">{{ $j->active_tawis_count }} / {{ $j->tawis_count }}</td>
                        <td class="px-3 py-2"><x-status-badge :active="$j->is_active" /></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-3 py-6 text-center text-slate-500">Hakuna Jimbo lililopatikana.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $majimbo->links() }}</div>
    </x-card>
@endsection
