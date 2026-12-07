@extends('layouts.app')

@section('title', 'Mradi: '.$project->name)

@section('breadcrumbs')
    <a href="{{ route('projects.index') }}" class="hover:underline">Miradi</a> /
    {{ $project->levelLabel() }} / {{ $project->name }}
@endsection

@section('content')
    @if (auth()->user()->cannot('update', $project))
        <div class="rounded-md border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
            <strong>Mtazamo wa KMT Baraza Kuu (Kusoma tu):</strong> Unaona mradi huu, shughuli zake na mapato yake, lakini huwezi kuhariri chochote.
        </div>
    @endif

    <div class="flex flex-wrap items-start justify-between gap-4 rounded-lg bg-white p-5 shadow-sm">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wide text-sky-600">{{ $project->levelLabel() }} · {{ $project->statusLabel() }}</div>
            <h2 class="text-2xl font-bold">{{ $project->name }}</h2>
            <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-600">
                @if ($project->code) <span class="font-mono text-xs">{{ $project->code }}</span> · @endif
                @if ($project->unitUrl())
                    <a href="{{ $project->unitUrl() }}" class="text-sky-600 hover:underline">{{ $project->unitName() }}</a>
                @else
                    <span>{{ $project->unitName() }}</span>
                @endif
                @if ($project->department) · Idara: {{ $project->department->name }} @endif
                @if ($project->category) · {{ $project->category }} @endif
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @can('update', $project)
                <a href="{{ route('projects.edit', $project) }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold hover:bg-slate-50">Hariri Mradi</a>
            @endcan
            @can('delete', $project)
                <form method="POST" action="{{ route('projects.destroy', $project) }}" onsubmit="return confirm('Ondoa mradi huu?')">
                    @csrf @method('DELETE')
                    <button class="rounded-md border border-red-300 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">Ondoa</button>
                </form>
            @endcan
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Bajeti (TZS)" :value="number_format((float) $project->budget, 2)" color="slate" />
        <x-stat label="Jumla ya Mapato (TZS)" :value="number_format($totalRevenue, 2)" />
        <x-stat label="Shughuli Zilizorekodiwa" :value="$project->activities->count()" color="sky" />
        <x-stat label="Msimamizi" :value="$project->manager_name ?: '—'" :hint="$project->manager_phone" color="violet" />
    </div>

    @if ($project->description)
        <x-card title="Maelezo ya Mradi">
            <p class="whitespace-pre-line text-sm text-slate-700">{{ $project->description }}</p>
            <div class="mt-2 text-xs text-slate-500">
                Kuanza: {{ $project->start_date?->format('d/m/Y') ?? '—' }} · Kukamilika: {{ $project->end_date?->format('d/m/Y') ?? '—' }}
            </div>
        </x-card>
    @endif

    <div class="grid gap-6 xl:grid-cols-2">
        {{-- Shughuli za Mradi --}}
        <x-card title="Shughuli za Mradi ({{ $project->activities->count() }})">
            @can('manageEntries', $project)
                <form method="POST" action="{{ route('projects.activities.store', $project) }}" class="mb-5 grid gap-3 rounded-md bg-slate-50 p-3 md:grid-cols-2">
                    @csrf
                    <input name="title" required placeholder="Jina la shughuli *" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm md:col-span-2">
                    <input name="activity_date" type="date" required value="{{ today()->format('Y-m-d') }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                    <select name="status" required class="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                        @foreach (App\Models\ProjectActivity::STATUSES as $val => $label)
                            <option value="{{ $val }}" @selected($val === 'completed')>{{ $label }}</option>
                        @endforeach
                    </select>
                    <textarea name="description" rows="2" placeholder="Maelezo mafupi (hiari)" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm md:col-span-2"></textarea>
                    <button class="rounded-md bg-sky-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-sky-600 md:col-span-2">+ Rekodi Shughuli</button>
                </form>
            @endcan

            @if ($project->activities->isEmpty())
                <p class="text-sm text-slate-500">Hakuna shughuli zilizorekodiwa bado.</p>
            @else
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($project->activities as $act)
                        <li class="py-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-medium">{{ $act->title }}</span>
                                <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700">{{ $act->statusLabel() }}</span>
                            </div>
                            <div class="text-xs text-slate-500">{{ $act->activity_date?->format('d/m/Y') }} · {{ $act->recorder?->name ?? 'Mfumo' }}</div>
                            @if ($act->description) <p class="mt-1 text-xs text-slate-600">{{ $act->description }}</p> @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        {{-- Mapato ya Mradi --}}
        <x-card title="Mapato ya Mradi (TZS {{ number_format($totalRevenue, 2) }})">
            @can('manageEntries', $project)
                <form method="POST" action="{{ route('projects.revenues.store', $project) }}" class="mb-5 grid gap-3 rounded-md bg-slate-50 p-3 md:grid-cols-2">
                    @csrf
                    <input name="source" required placeholder="Chanzo cha mapato *" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm md:col-span-2">
                    <input name="amount" type="number" step="0.01" min="0.01" required placeholder="Kiasi (TZS) *" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                    <input name="received_date" type="date" required value="{{ today()->format('Y-m-d') }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                    <input name="reference" placeholder="Kumbukumbu / Risiti (hiari)" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                    <input name="notes" placeholder="Maelezo (hiari)" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                    <button class="rounded-md bg-sky-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-sky-600 md:col-span-2">+ Rekodi Mapato</button>
                </form>
            @endcan

            @if ($project->revenues->isEmpty())
                <p class="text-sm text-slate-500">Hakuna mapato yaliyorekodiwa bado.</p>
            @else
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($project->revenues as $rev)
                        <li class="flex items-start justify-between gap-3 py-2.5">
                            <div>
                                <div class="font-medium">{{ $rev->source }}</div>
                                <div class="text-xs text-slate-500">{{ $rev->received_date?->format('d/m/Y') }}{{ $rev->reference ? ' · '.$rev->reference : '' }} · {{ $rev->recorder?->name ?? 'Mfumo' }}</div>
                                @if ($rev->notes) <div class="text-xs text-slate-600">{{ $rev->notes }}</div> @endif
                            </div>
                            <span class="font-semibold text-sky-600">+{{ number_format((float) $rev->amount, 2) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>
@endsection
