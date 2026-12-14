@extends('layouts.app')

@section('title', 'Idara: '.$department->name)

@section('breadcrumbs')
    <a href="{{ route('departments.index') }}" class="hover:underline">Idara</a> /
    {{ $department->levelLabel() }} / {{ $department->name }}
@endsection

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4 rounded-lg bg-white p-5 shadow-sm">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wide text-sky-600">{{ $department->levelLabel() }}</div>
            <h2 class="text-2xl font-bold">{{ $department->name }}</h2>
            <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-600">
                @if ($department->code) <span class="font-mono text-xs">{{ $department->code }}</span> · @endif
                @if ($department->unitUrl())
                    <a href="{{ $department->unitUrl() }}" class="text-sky-600 hover:underline">{{ $department->unitName() }}</a>
                @else
                    <span>{{ $department->unitName() }}</span>
                @endif
                <x-status-badge :active="$department->is_active" />
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @can('update', $department)
                <a href="{{ route('departments.edit', $department) }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold hover:bg-slate-50">Hariri</a>
                <form method="POST" action="{{ route('departments.status', $department) }}">
                    @csrf @method('PATCH')
                    <button class="rounded-md border px-3 py-1.5 text-xs font-semibold {{ $department->is_active ? 'border-amber-400 text-amber-700' : 'border-sky-400 text-sky-600' }}">
                        {{ $department->is_active ? 'Zima' : 'Washa' }}
                    </button>
                </form>
            @endcan
            @can('delete', $department)
                <form method="POST" action="{{ route('departments.destroy', $department) }}" onsubmit="return confirm('Ondoa idara hii?')">
                    @csrf @method('DELETE')
                    <button class="rounded-md border border-red-300 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">Ondoa</button>
                </form>
            @endcan
        </div>
    </div>

    <div class="grid gap-6 md:grid-cols-2">
        <x-card title="Taarifa za Idara">
            <dl class="grid gap-y-3 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-slate-500">Kiongozi wa Idara</dt><dd class="font-medium">{{ $department->leader_name ?: '—' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Simu</dt><dd>{{ $department->leader_phone ?: '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Barua pepe</dt><dd>{{ $department->leader_email ?: '—' }}</dd></div>
                @if ($department->description)
                    <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Maelezo</dt><dd class="whitespace-pre-line">{{ $department->description }}</dd></div>
                @endif
            </dl>
        </x-card>

        <x-card title="Viongozi wa Idara Hii ({{ $department->leaders->count() }})">
            @can('update', $department)
                <form method="POST" action="{{ route('departments.leaders.store', $department) }}" class="mb-5 grid gap-3 rounded-md bg-slate-50 p-3 md:grid-cols-2">
                    @csrf
                    <input name="full_name" required placeholder="Jina kamili la kiongozi *" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                    <input name="title" required placeholder="Cheo (mf. Mwenyekiti, Katibu, Mweka Hazina) *" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                    <input name="phone" placeholder="Simu (hiari)" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                    <input name="email" type="email" placeholder="Barua pepe (hiari)" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                    <div>
                        <label class="block text-xs font-medium text-slate-600">Tarehe ya Kuanza Uongozi (hiari)</label>
                        <input name="term_start" type="date" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600">Tarehe ya Kumaliza Muda wa Uongozi (hiari)</label>
                        <input name="term_end" type="date" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                    </div>
                    <button class="rounded-md bg-sky-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-sky-600 md:col-span-2">+ Ongeza Kiongozi wa Idara</button>
                </form>
            @endcan

            @if ($department->leaders->isEmpty())
                <p class="text-sm text-slate-500">Hakuna viongozi wa idara walioongezwa bado.</p>
            @else
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($department->leaders as $dl)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                            <div>
                                <div class="font-medium">{{ $dl->full_name }} <span class="text-xs font-normal text-slate-500">· {{ $dl->title }}</span></div>
                                <div class="text-xs text-slate-500">
                                    {{ collect([$dl->phone, $dl->email])->filter()->implode(' · ') ?: 'Hakuna mawasiliano' }}
                                    @if ($dl->term_start)
                                        · {{ $dl->term_start->format('d/m/Y') }}{{ $dl->term_end ? ' → '.$dl->term_end->format('d/m/Y') : '' }}
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-status-badge :active="$dl->is_active" />
                                @can('update', $department)
                                    <form method="POST" action="{{ route('departments.leaders.status', [$department, $dl]) }}">
                                        @csrf @method('PATCH')
                                        <button class="text-xs text-sky-600 hover:underline">{{ $dl->is_active ? 'Sitisha' : 'Washa' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('departments.leaders.destroy', [$department, $dl]) }}" onsubmit="return confirm('Ondoa kiongozi huyu?')">
                                        @csrf @method('DELETE')
                                        <button class="text-xs text-red-600 hover:underline">Ondoa</button>
                                    </form>
                                @endcan
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        <x-card title="Miradi ya Idara Hii ({{ $department->projects->count() }})">
            @if ($department->projects->isEmpty())
                <p class="text-sm text-slate-500">Hakuna miradi iliyohusishwa na idara hii.</p>
            @else
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($department->projects as $p)
                        <li class="flex items-center justify-between py-2">
                            <a href="{{ route('projects.show', $p) }}" class="font-medium text-sky-700 hover:underline">{{ $p->name }}</a>
                            <span class="text-xs text-slate-500">{{ $p->statusLabel() }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>
@endsection
