@extends('layouts.app')

@section('title', 'Jimbo: '.$jimbo->name)

@section('breadcrumbs')
    KMT Baraza Kuu /
    @can('view', $jimbo->diocese)
        <a href="{{ route('dioceses.show', $jimbo->diocese_id) }}" class="hover:underline">{{ $jimbo->diocese?->name }}</a>
    @else
        {{ $jimbo->diocese?->name }}
    @endcan
    / {{ $jimbo->name }}
@endsection

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4 rounded-lg bg-white p-5 shadow-sm">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wide text-sky-700">Dashibodi ya Jimbo</div>
            <h2 class="text-2xl font-bold">{{ $jimbo->name }}</h2>
            <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                <span class="font-mono">{{ $jimbo->code }}</span> · Dayosisi: {{ $jimbo->diocese?->name }} · {{ $jimbo->region }}, {{ $jimbo->district }}
                <x-status-badge :active="$jimbo->is_active" />
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @can('createTawi', $jimbo)
                <a href="{{ route('majimbo.tawis.create', $jimbo) }}" class="rounded-md bg-sky-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-sky-600">+ Sajili Tawi</a>
            @endcan
            @can('update', $jimbo)
                <a href="{{ route('majimbo.edit', $jimbo) }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold hover:bg-slate-50">Hariri</a>
            @endcan
            @if (! $pendingTransfer)
                @can('requestTransfer', $jimbo)
                    <a href="{{ route('transfers.create', ['type' => 'jimbo', 'unit' => $jimbo->id]) }}" class="rounded-md border border-amber-400 px-3 py-1.5 text-xs font-semibold text-amber-700 hover:bg-amber-50">Omba Uhamisho</a>
                @endcan
            @endif
            @can('toggleStatus', $jimbo)
                @include('org._status-toggle', ['unit' => $jimbo, 'route' => 'majimbo.status'])
            @endcan
        </div>
    </div>

    @if ($pendingTransfer)
        <div class="rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Kuna ombi la uhamisho linalosubiri idhini kwa Jimbo hili.
            <a href="{{ route('transfers.show', $pendingTransfer) }}" class="font-semibold underline">Angalia ombi #{{ $pendingTransfer->id }}</a>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat label="Matawi" :value="$stats['tawis']" :hint="$stats['tawis_active'].' hai'" color="violet" />
        <x-stat label="Washirika" :value="number_format($stats['members'])" color="slate" />
        <x-stat label="Tarehe ya Usajili" :value="$jimbo->registration_date?->format('d/m/Y')" color="sky" />
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-card title="Matawi ya Jimbo Hili ({{ $tawis->count() }})">
                <x-slot:actions>
                    @can('createTawi', $jimbo)
                        <a href="{{ route('majimbo.tawis.create', $jimbo) }}" class="rounded-md bg-sky-500 px-3 py-1 text-xs font-semibold text-white">+ Sajili Tawi</a>
                    @endcan
                </x-slot:actions>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                        <tr><th class="px-3 py-2">Namba</th><th class="px-3 py-2">Tawi</th><th class="px-3 py-2">Mahali</th><th class="px-3 py-2">Mchungaji</th><th class="px-3 py-2 text-right">Washirika</th><th class="px-3 py-2">Hali</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                        @forelse ($tawis as $t)
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs">{{ $t->code }}</td>
                                <td class="px-3 py-2"><a href="{{ route('tawis.show', $t) }}" class="font-medium text-sky-700 hover:underline">{{ $t->name }}</a></td>
                                <td class="px-3 py-2">{{ $t->district }}{{ $t->location ? ', '.$t->location : '' }}</td>
                                <td class="px-3 py-2">{{ $t->leader_name ?: '—' }}</td>
                                <td class="px-3 py-2 text-right">{{ $t->members_count }}</td>
                                <td class="px-3 py-2"><x-status-badge :active="$t->is_active" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-3 py-4 text-center text-slate-500">Jimbo hili halina Matawi bado — linaweza kuendelea kusajili washirika, fedha, idara na miradi moja kwa moja hapa chini.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>

            {{-- Direct Jimbo Members & Finance (works even when Jimbo has no Matawi) --}}
            <div class="grid gap-6 md:grid-cols-2">
                <x-card title="Washirika wa Jimbo ({{ $stats['direct_members'] }})">
                    <x-slot:actions>
                        <a href="{{ route('members.index', ['jimbo_id' => $jimbo->id]) }}" class="text-xs text-sky-600 hover:underline">Wote →</a>
                        @if ($jimbo->is_active && auth()->user()->ownsUnit($jimbo))
                            <a href="{{ route('members.create', ['jimbo_id' => $jimbo->id]) }}" class="rounded-md bg-sky-500 px-2.5 py-1 text-xs font-semibold text-white">+ Mshirika</a>
                        @endif
                    </x-slot:actions>
                    <ul class="divide-y divide-slate-100 text-sm">
                        @forelse ($directMembers as $m)
                            <li class="flex justify-between py-1.5">
                                <span>{{ $m->fullName() }}</span>
                                <span class="font-mono text-xs text-slate-500">{{ $m->membership_number }}</span>
                            </li>
                        @empty
                            <li class="py-2 text-slate-500">Hakuna washirika wa moja kwa moja Jimboni.</li>
                        @endforelse
                    </ul>
                </x-card>

                <x-card title="Fedha za Jimbo (Salio: TZS {{ number_format($finance['balance'], 2) }})">
                    <x-slot:actions>
                        <a href="{{ route('finance.index', ['jimbo_id' => $jimbo->id]) }}" class="text-xs text-sky-600 hover:underline">Yote →</a>
                        @if ($jimbo->is_active && auth()->user()->ownsUnit($jimbo))
                            <a href="{{ route('finance.create', ['jimbo_id' => $jimbo->id]) }}" class="rounded-md bg-sky-500 px-2.5 py-1 text-xs font-semibold text-white">+ Muamala</a>
                        @endif
                    </x-slot:actions>
                    <ul class="divide-y divide-slate-100 text-sm">
                        @forelse ($directTransactions as $tx)
                            <li class="flex justify-between py-1.5">
                                <span>{{ $tx->category }} <span class="text-xs text-slate-400">{{ $tx->transaction_date?->format('d/m') }}</span></span>
                                <span class="{{ $tx->type === 'income' ? 'text-sky-600' : 'text-red-700' }}">{{ $tx->type === 'income' ? '+' : '−' }}{{ number_format((float) $tx->amount, 2) }}</span>
                            </li>
                        @empty
                            <li class="py-2 text-slate-500">Hakuna miamala ya moja kwa moja Jimboni.</li>
                        @endforelse
                    </ul>
                </x-card>
            </div>

            @include('org._history', ['history' => $history, 'historyTitle' => 'Historia Kamili ya Jimbo (ikiwemo Matawi yake)'])
        </div>

        <div class="space-y-6">
            @include('org._details', ['unit' => $jimbo, 'leaderLabel' => 'Kiongozi wa Jimbo'])
            @include('org._admins', ['unit' => $jimbo, 'admins' => $admins, 'assignRole' => App\Enums\UserRole::JimboAdmin, 'createParams' => ['role' => 'jimbo_admin', 'jimbo_id' => $jimbo->id]])
            @include('org._leaders', ['unit' => $jimbo, 'leaders' => $leaders, 'createParams' => ['level' => 'jimbo', 'jimbo_id' => $jimbo->id]])
            @include('org._departments', ['unit' => $jimbo, 'departments' => $departments, 'createParams' => ['level' => 'jimbo', 'jimbo_id' => $jimbo->id]])
            @include('org._projects', ['unit' => $jimbo, 'projects' => $projects])
            @include('org._services', ['unit' => $jimbo, 'services' => $services, 'createParams' => ['level' => 'jimbo', 'jimbo_id' => $jimbo->id]])
            @include('org._documents', ['unit' => $jimbo, 'documents' => $documents])
            @include('org._transfers', ['transfers' => $transfers])
        </div>
    </div>
@endsection
