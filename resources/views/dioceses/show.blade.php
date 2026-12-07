@extends('layouts.app')

@section('title', 'Dayosisi: '.$diocese->name)

@section('breadcrumbs')
    KMT Baraza Kuu /
    @if (auth()->user()->isNational())<a href="{{ route('dioceses.index') }}" class="hover:underline">Dayosisi</a> /@endif
    {{ $diocese->name }}
@endsection

@section('content')
    {{-- Header & actions --}}
    <div class="flex flex-wrap items-start justify-between gap-4 rounded-lg bg-white p-5 shadow-sm">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wide text-sky-600">Dashibodi ya Dayosisi</div>
            <h2 class="text-2xl font-bold">{{ $diocese->name }}</h2>
            <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                <span class="font-mono">{{ $diocese->code }}</span> · {{ $diocese->region }}, {{ $diocese->district }}
                <x-status-badge :active="$diocese->is_active" />
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @can('createJimbo', $diocese)
                <a href="{{ route('dioceses.majimbo.create', $diocese) }}" class="rounded-md bg-sky-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-sky-600">+ Sajili Jimbo</a>
            @endcan
            @can('update', $diocese)
                <a href="{{ route('dioceses.edit', $diocese) }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold hover:bg-slate-50">Hariri</a>
            @endcan
            @can('toggleStatus', $diocese)
                @include('org._status-toggle', ['unit' => $diocese, 'route' => 'dioceses.status'])
            @endcan
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Majimbo" :value="$stats['majimbo']" :hint="$stats['majimbo_active'].' hai'" color="sky" />
        <x-stat label="Matawi" :value="$stats['tawis']" :hint="$stats['tawis_active'].' hai'" color="violet" />
        <x-stat label="Washirika" :value="number_format($stats['members'])" color="slate" />
        <x-stat label="Tarehe ya Usajili" :value="$diocese->registration_date?->format('d/m/Y')" />
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            {{-- Majimbo section --}}
            <x-card title="Majimbo ya Dayosisi Hii ({{ $majimbo->count() }})">
                <x-slot:actions>
                    @can('createJimbo', $diocese)
                        <a href="{{ route('dioceses.majimbo.create', $diocese) }}" class="rounded-md bg-sky-500 px-3 py-1 text-xs font-semibold text-white">+ Sajili Jimbo</a>
                    @endcan
                </x-slot:actions>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                        <tr><th class="px-3 py-2">Namba</th><th class="px-3 py-2">Jimbo</th><th class="px-3 py-2">Kiongozi</th><th class="px-3 py-2 text-right">Matawi (hai/jumla)</th><th class="px-3 py-2">Hali</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                        @forelse ($majimbo as $j)
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs">{{ $j->code }}</td>
                                <td class="px-3 py-2"><a href="{{ route('majimbo.show', $j) }}" class="font-medium text-sky-700 hover:underline">{{ $j->name }}</a></td>
                                <td class="px-3 py-2">{{ $j->leader_name ?: '—' }}</td>
                                <td class="px-3 py-2 text-right">{{ $j->active_tawis_count }} / {{ $j->tawis_count }}</td>
                                <td class="px-3 py-2"><x-status-badge :active="$j->is_active" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-3 py-4 text-center text-slate-500">Bado hakuna Jimbo lililosajiliwa.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>

            {{-- Matawi of the whole diocese --}}
            <x-card title="Matawi Yote ya Dayosisi ({{ $tawis->total() }})">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                        <tr><th class="px-3 py-2">Namba</th><th class="px-3 py-2">Tawi</th><th class="px-3 py-2">Jimbo</th><th class="px-3 py-2">Mchungaji</th><th class="px-3 py-2 text-right">Washirika</th><th class="px-3 py-2">Hali</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                        @forelse ($tawis as $t)
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs">{{ $t->code }}</td>
                                <td class="px-3 py-2"><a href="{{ route('tawis.show', $t) }}" class="font-medium text-sky-700 hover:underline">{{ $t->name }}</a></td>
                                <td class="px-3 py-2">{{ $t->jimbo?->name }}</td>
                                <td class="px-3 py-2">{{ $t->leader_name ?: '—' }}</td>
                                <td class="px-3 py-2 text-right">{{ $t->members_count }}</td>
                                <td class="px-3 py-2"><x-status-badge :active="$t->is_active" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-3 py-4 text-center text-slate-500">Bado hakuna Tawi.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $tawis->links() }}</div>
            </x-card>

            @include('org._history', ['history' => $history, 'historyTitle' => 'Historia Kamili ya Dayosisi (ikiwemo Majimbo na Matawi yake)'])
        </div>

        <div class="space-y-6">
            @include('org._details', ['unit' => $diocese, 'leaderLabel' => 'Askofu / Kiongozi'])
            @include('org._admins', ['unit' => $diocese, 'admins' => $admins, 'assignRole' => App\Enums\UserRole::DioceseAdmin, 'createParams' => ['role' => 'diocese_admin', 'diocese_id' => $diocese->id]])
            @include('org._leaders', ['unit' => $diocese, 'leaders' => $leaders, 'createParams' => ['level' => 'diocese', 'diocese_id' => $diocese->id]])
            @include('org._departments', ['unit' => $diocese, 'departments' => $departments, 'createParams' => ['level' => 'diocese', 'diocese_id' => $diocese->id]])
            @include('org._projects', ['unit' => $diocese, 'projects' => $projects])
            @include('org._documents', ['unit' => $diocese, 'documents' => $documents])
            @include('org._transfers', ['transfers' => $transfers])
        </div>
    </div>
@endsection
