@extends('layouts.app')

@section('title', 'Kiongozi: '.$leader->full_name)

@section('breadcrumbs')
    <a href="{{ route('leaders.index') }}" class="hover:underline">Viongozi</a> /
    <a href="{{ route('leaders.index', ['level' => $leader->level]) }}" class="hover:underline">{{ $leader->levelLabel() }}</a> /
    {{ $leader->full_name }}
@endsection

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4 rounded-lg bg-white p-5 shadow-sm">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wide text-sky-600">{{ $leader->levelLabel() }}</div>
            <h2 class="text-2xl font-bold">{{ $leader->full_name }}</h2>
            <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-600">
                <span class="font-medium">{{ $leader->title }}</span>
                @if ($leader->department) <span>· {{ $leader->department }}</span> @endif
                <span>·</span>
                @if ($leader->unitUrl())
                    <a href="{{ $leader->unitUrl() }}" class="text-sky-600 hover:underline">{{ $leader->unitName() }}</a>
                @else
                    <span>{{ $leader->unitName() }}</span>
                @endif
                <x-status-badge :active="$leader->is_active" />
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @can('update', $leader)
                <a href="{{ route('leaders.edit', $leader) }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold hover:bg-slate-50">Hariri</a>
                <form method="POST" action="{{ route('leaders.status', $leader) }}">
                    @csrf @method('PATCH')
                    <button class="rounded-md border px-3 py-1.5 text-xs font-semibold {{ $leader->is_active ? 'border-amber-400 text-amber-700 hover:bg-amber-50' : 'border-sky-400 text-sky-600 hover:bg-sky-50' }}">
                        {{ $leader->is_active ? 'Sitisha (Deactivate)' : 'Washa (Activate)' }}
                    </button>
                </form>
            @endcan
            @can('delete', $leader)
                <form method="POST" action="{{ route('leaders.destroy', $leader) }}" onsubmit="return confirm('Ondoa kiongozi huyu kwenye orodha?')">
                    @csrf @method('DELETE')
                    <button class="rounded-md border border-red-300 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">Ondoa</button>
                </form>
            @endcan
        </div>
    </div>

    <div class="grid gap-6 md:grid-cols-2">
        <x-card title="Maelezo Binafsi na Mawasiliano">
            <dl class="grid gap-y-3 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-slate-500">Jina Kamili</dt><dd class="font-medium">{{ $leader->full_name }}</dd></div>
                <div><dt class="text-xs text-slate-500">Jinsia</dt><dd>{{ match($leader->gender) { 'male' => 'Me (Male)', 'female' => 'Ke (Female)', default => '—' } }}</dd></div>
                <div><dt class="text-xs text-slate-500">Simu</dt><dd>{{ $leader->phone ?: '—' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Barua pepe</dt><dd>{{ $leader->email ?: '—' }}</dd></div>
            </dl>
        </x-card>

        <x-card title="Nafasi na Muda wa Uongozi">
            <dl class="grid gap-y-3 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-slate-500">Ngazi</dt><dd>{{ $leader->levelLabel() }}</dd></div>
                <div><dt class="text-xs text-slate-500">Kitengo</dt><dd>
                    @if ($leader->unitUrl())
                        <a href="{{ $leader->unitUrl() }}" class="font-medium text-sky-600 hover:underline">{{ $leader->unitName() }}</a>
                    @else
                        {{ $leader->unitName() }}
                    @endif
                </dd></div>
                <div><dt class="text-xs text-slate-500">Cheo / Nafasi</dt><dd class="font-medium">{{ $leader->title }}</dd></div>
                <div><dt class="text-xs text-slate-500">Idara / Kamati</dt><dd>{{ $leader->department ?: '—' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Tarehe ya Kuanza</dt><dd>{{ $leader->term_start?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Tarehe ya Kumaliza Muda</dt><dd>{{ $leader->term_end?->format('d/m/Y') ?? '—' }}</dd></div>
            </dl>
        </x-card>

        @if ($leader->notes)
            <x-card title="Maelezo ya Ziada / Wasifu" class="md:col-span-2">
                <p class="whitespace-pre-line text-sm text-slate-700">{{ $leader->notes }}</p>
            </x-card>
        @endif

        <div class="text-xs text-slate-500 md:col-span-2">
            Amesajiliwa na {{ $leader->creator?->name ?? '—' }} ({{ $leader->created_at?->format('d/m/Y H:i') }})
            · Imesasishwa na {{ $leader->updater?->name ?? '—' }} ({{ $leader->updated_at?->format('d/m/Y H:i') }})
        </div>
    </div>
@endsection
