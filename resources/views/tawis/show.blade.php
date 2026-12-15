@extends('layouts.app')

@section('title', 'Tawi: '.$tawi->name)

@section('breadcrumbs')
    KMT Baraza Kuu /
    @can('view', $tawi->jimbo->diocese)
        <a href="{{ route('dioceses.show', $tawi->jimbo->diocese_id) }}" class="hover:underline">{{ $tawi->jimbo->diocese?->name }}</a>
    @else
        {{ $tawi->jimbo->diocese?->name }}
    @endcan
    /
    @can('view', $tawi->jimbo)
        <a href="{{ route('majimbo.show', $tawi->jimbo_id) }}" class="hover:underline">{{ $tawi->jimbo->name }}</a>
    @else
        {{ $tawi->jimbo->name }}
    @endcan
    / {{ $tawi->name }}
@endsection

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4 rounded-lg bg-white p-5 shadow-sm">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wide text-violet-700">Dashibodi ya Tawi</div>
            <h2 class="text-2xl font-bold">{{ $tawi->name }}</h2>
            <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                <span class="font-mono">{{ $tawi->code }}</span> · Jimbo: {{ $tawi->jimbo?->name }} · Dayosisi: {{ $tawi->jimbo?->diocese?->name }}
                <x-status-badge :active="$tawi->is_active" />
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @can('update', $tawi)
                <a href="{{ route('tawis.edit', $tawi) }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold hover:bg-slate-50">Hariri</a>
            @endcan
            @if (! $pendingTransfer)
                @can('requestTransfer', $tawi)
                    <a href="{{ route('transfers.create', ['type' => 'tawi', 'unit' => $tawi->id]) }}" class="rounded-md border border-amber-400 px-3 py-1.5 text-xs font-semibold text-amber-700 hover:bg-amber-50">Omba Uhamisho</a>
                @endcan
            @endif
            @can('toggleStatus', $tawi)
                @include('org._status-toggle', ['unit' => $tawi, 'route' => 'tawis.status'])
            @endcan
        </div>
    </div>

    @if ($pendingTransfer)
        <div class="rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Kuna ombi la uhamisho linalosubiri idhini kwa Tawi hili.
            <a href="{{ route('transfers.show', $pendingTransfer) }}" class="font-semibold underline">Angalia ombi #{{ $pendingTransfer->id }}</a>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Washirika" :value="number_format($membership['total'])" :hint="$membership['active'].' hai · Me '.$membership['male'].' · Ke '.$membership['female']" color="slate" />
        @if ($canSeeRecords)
            <x-stat label="Mapato (TZS)" :value="number_format($finance['income'], 2)" />
            <x-stat label="Matumizi (TZS)" :value="number_format($finance['expense'], 2)" color="red" />
            <x-stat label="Salio (TZS)" :value="number_format($finance['balance'], 2)" color="sky" />
        @endif
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            @if ($canSeeRecords)
                <x-card title="Washirika wa Karibuni">
                    <x-slot:actions>
                        <a href="{{ route('members.index', ['tawi_id' => $tawi->id]) }}" class="text-xs text-sky-600 hover:underline">Wote →</a>
                        @if ($tawi->is_active && auth()->user()->ownsUnit($tawi))
                            <a href="{{ route('members.create', ['tawi_id' => $tawi->id]) }}" class="rounded-md bg-sky-500 px-3 py-1 text-xs font-semibold text-white">+ Sajili Mshirika</a>
                        @endif
                    </x-slot:actions>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <tbody class="divide-y divide-slate-100">
                            @forelse ($recentMembers as $m)
                                <tr>
                                    <td class="py-2 font-mono text-xs">{{ $m->membership_number }}</td>
                                    <td class="py-2">{{ $m->fullName() }}</td>
                                    <td class="py-2 text-xs text-slate-500">{{ $m->gender === 'male' ? 'Me' : 'Ke' }}</td>
                                    <td class="py-2 text-xs text-slate-500">{{ $m->phone }}</td>
                                </tr>
                            @empty
                                <tr><td class="py-3 text-slate-500">Hakuna washirika waliosajiliwa.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-card>

                <x-card title="Miamala ya Fedha ya Karibuni">
                    <x-slot:actions>
                        <a href="{{ route('finance.index', ['tawi_id' => $tawi->id]) }}" class="text-xs text-sky-600 hover:underline">Yote →</a>
                        @if ($tawi->is_active && auth()->user()->ownsUnit($tawi))
                            <a href="{{ route('finance.create', ['tawi_id' => $tawi->id]) }}" class="rounded-md bg-sky-500 px-3 py-1 text-xs font-semibold text-white">+ Rekodi Muamala</a>
                        @endif
                    </x-slot:actions>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <tbody class="divide-y divide-slate-100">
                            @forelse ($recentTransactions as $tx)
                                <tr>
                                    <td class="py-2 text-xs">{{ $tx->transaction_date?->format('d/m/Y') }}</td>
                                    <td class="py-2">{{ $tx->category }}</td>
                                    <td class="py-2 text-right {{ $tx->type === 'income' ? 'text-sky-600' : 'text-red-700' }}">
                                        {{ $tx->type === 'income' ? '+' : '−' }}{{ number_format((float) $tx->amount, 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td class="py-3 text-slate-500">Hakuna miamala iliyorekodiwa.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-card>
            @endif

            @include('org._history', ['history' => $history, 'historyTitle' => 'Historia Kamili ya Tawi'])
        </div>

        <div class="space-y-6">
            @include('org._details', ['unit' => $tawi, 'leaderLabel' => 'Mchungaji / Kiongozi'])
            @include('org._admins', ['unit' => $tawi, 'admins' => $admins, 'assignRole' => App\Enums\UserRole::TawiAdmin, 'createParams' => ['role' => 'tawi_admin', 'tawi_id' => $tawi->id]])
            @include('org._leaders', ['unit' => $tawi, 'leaders' => $leaders, 'createParams' => ['level' => 'tawi', 'tawi_id' => $tawi->id]])
            @include('org._departments', ['unit' => $tawi, 'departments' => $departments, 'createParams' => ['level' => 'tawi', 'tawi_id' => $tawi->id]])
            @include('org._projects', ['unit' => $tawi, 'projects' => $projects])
            @include('org._services', ['unit' => $tawi, 'services' => $services, 'createParams' => ['level' => 'tawi', 'tawi_id' => $tawi->id]])
            @include('org._documents', ['unit' => $tawi, 'documents' => $documents])
            @include('org._transfers', ['transfers' => $transfers])
        </div>
    </div>
@endsection
