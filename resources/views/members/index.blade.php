@extends('layouts.app')

@section('title', 'Washirika / Members')

@section('content')
    <x-card>
        <form method="GET" class="space-y-3">
            <x-org-selector level="tawi" :required="false" :diocese="request('diocese_id')" :jimbo="request('jimbo_id')" :tawi="request('tawi_id')" />
            <div class="flex flex-wrap gap-3">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Tafuta jina au namba ya ushirika" class="flex-1 rounded-md border border-slate-300 px-3 py-2 text-sm">
                <button class="rounded-md bg-slate-700 px-4 py-2 text-sm text-white">Chuja</button>
                @if (auth()->user()->recordsForOwnUnit())
                    <a href="{{ route('members.create', array_filter(['tawi_id' => request('tawi_id')])) }}" class="rounded-md bg-sky-500 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-600">+ Sajili Mshirika</a>
                @endif
            </div>
        </form>
    </x-card>

    <x-card title="Washirika ({{ $members->total() }})">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr><th class="px-3 py-2 hidden md:table-cell">Namba</th><th class="px-3 py-2">Jina</th><th class="px-3 py-2 hidden md:table-cell">Jinsia</th><th class="px-3 py-2">Tawi</th><th class="px-3 py-2 hidden md:table-cell">Jimbo</th><th class="px-3 py-2 hidden lg:table-cell">Alivyojiunga</th><th class="px-3 py-2 hidden lg:table-cell">Fani / Ajira</th><th class="px-3 py-2">Simu</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($members as $m)
                    <tr>
                        <td class="px-3 py-2 font-mono text-xs hidden md:table-cell">{{ $m->membership_number }}</td>
                        <td class="px-3 py-2 font-medium">
                            <div>{{ $m->fullName() }}</div>
                            <div class="text-[11px] font-mono text-slate-500 md:hidden">{{ $m->membership_number }}</div>
                        </td>
                        <td class="px-3 py-2 hidden md:table-cell">{{ $m->gender === 'male' ? 'Me' : 'Ke' }}</td>
                        <td class="px-3 py-2">{{ $m->tawi?->name ?? '— (Moja kwa moja Jimboni)' }}</td>
                        <td class="px-3 py-2 hidden md:table-cell">{{ $m->resolvedJimbo()?->name }}</td>
                        <td class="px-3 py-2 text-xs text-slate-600 hidden lg:table-cell">{{ $m->originLabel() }}</td>
                        <td class="px-3 py-2 text-xs text-slate-600 hidden lg:table-cell">
                            <div>{{ $m->skills ?: '—' }}</div>
                            @if ($m->employment_status)
                                <div class="text-slate-400">{{ $m->employmentLabel() }}</div>
                            @endif
                        </td>
                        <td class="px-3 py-2">{{ $m->phone }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-3 py-6 text-center text-slate-500">Hakuna washirika.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $members->links() }}</div>
    </x-card>
@endsection
