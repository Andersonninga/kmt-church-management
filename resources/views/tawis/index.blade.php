@extends('layouts.app')

@section('title', 'Matawi')

@section('content')
    <x-card>
        <form method="GET" class="grid gap-3 md:grid-cols-6">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Tafuta jina, namba, wilaya, mchungaji…"
                   class="rounded-md border border-slate-300 px-3 py-2 text-sm md:col-span-2">
            <select name="diocese_id" class="rounded-md border border-slate-300 px-3 py-2 text-sm" onchange="this.form.jimbo_id.value=''; this.form.submit()">
                <option value="">Dayosisi zote</option>
                @foreach ($dioceses as $d)
                    <option value="{{ $d->id }}" @selected((string) request('diocese_id') === (string) $d->id)>{{ $d->name }}</option>
                @endforeach
            </select>
            <select name="jimbo_id" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Majimbo yote</option>
                @foreach ($majimbo as $j)
                    <option value="{{ $j->id }}" @selected((string) request('jimbo_id') === (string) $j->id)>{{ $j->name }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Hali zote</option>
                <option value="active" @selected(request('status') === 'active')>Hai</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Yamezimwa</option>
            </select>
            <button class="rounded-md bg-slate-700 px-3 py-2 text-sm text-white">Chuja</button>
        </form>
        <p class="mt-3 text-xs text-slate-500">Kusajili Tawi jipya, fungua Jimbo husika kisha bofya “+ Sajili Tawi”. Kila Tawi lazima liwe chini ya Jimbo moja lililosajiliwa.</p>
    </x-card>

    <x-card title="Matawi ({{ $tawis->total() }})">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-3 py-2 hidden md:table-cell">Namba</th><th class="px-3 py-2">Tawi</th><th class="px-3 py-2">Jimbo</th><th class="px-3 py-2 hidden md:table-cell">Dayosisi</th>
                    <th class="px-3 py-2 hidden md:table-cell">Mkoa / Wilaya</th><th class="px-3 py-2 hidden md:table-cell">Mchungaji</th><th class="px-3 py-2 text-right hidden md:table-cell">Washirika</th><th class="px-3 py-2">Hali</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($tawis as $t)
                    <tr class="hover:bg-slate-50">
                        <td class="px-3 py-2 font-mono text-xs hidden md:table-cell">{{ $t->code }}</td>
                        <td class="px-3 py-2"><a href="{{ route('tawis.show', $t) }}" class="font-medium text-sky-700 hover:underline">{{ $t->name }}</a></td>
                        <td class="px-3 py-2">{{ $t->jimbo?->name }}</td>
                        <td class="px-3 py-2 hidden md:table-cell">{{ $t->jimbo?->diocese?->name }}</td>
                        <td class="px-3 py-2 hidden md:table-cell">{{ $t->region }} / {{ $t->district }}</td>
                        <td class="px-3 py-2 hidden md:table-cell">{{ $t->leader_name ?: '—' }}</td>
                        <td class="px-3 py-2 text-right hidden md:table-cell">{{ $t->members_count }}</td>
                        <td class="px-3 py-2"><x-status-badge :active="$t->is_active" /></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-3 py-6 text-center text-slate-500">Hakuna Tawi lililopatikana.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $tawis->links() }}</div>
    </x-card>
@endsection
