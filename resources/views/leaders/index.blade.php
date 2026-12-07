@extends('layouts.app')

@section('title', 'Viongozi wa Kanisa / Organizational Leaders')

@section('content')
    @php
        $user = auth()->user();
        $tabs = ['' => ['label' => 'Wote', 'count' => $counts['all']]];
        if ($user->isNational()) {
            $tabs['national'] = ['label' => 'KMT Baraza Kuu', 'count' => $counts['national']];
        }
        if ($user->isNational() || $user->role === App\Enums\UserRole::DioceseAdmin) {
            $tabs['diocese'] = ['label' => 'Dayosisi', 'count' => $counts['diocese']];
        }
        if ($user->role !== App\Enums\UserRole::TawiAdmin) {
            $tabs['jimbo'] = ['label' => 'Jimbo', 'count' => $counts['jimbo']];
        }
        $tabs['tawi'] = ['label' => 'Tawi', 'count' => $counts['tawi']];
        $activeLevel = (string) request('level', '');
    @endphp

    <div class="flex flex-wrap gap-2">
        @foreach ($tabs as $key => $tab)
            <a href="{{ route('leaders.index', array_filter(['level' => $key ?: null, 'status' => request('status'), 'q' => request('q')])) }}"
               class="rounded-full px-4 py-1.5 text-sm font-medium {{ $activeLevel === $key ? 'bg-sky-500 text-white' : 'bg-white text-slate-700 shadow-sm hover:bg-slate-50' }}">
                {{ $tab['label'] }} <span class="ml-1 text-xs opacity-75">({{ $tab['count'] }})</span>
            </a>
        @endforeach
    </div>

    <x-card>
        <form method="GET" class="grid gap-3 md:grid-cols-5">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Tafuta jina, cheo, idara, simu…"
                   class="rounded-md border border-slate-300 px-3 py-2 text-sm md:col-span-2">
            <select name="level" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Ngazi zote</option>
                @foreach (App\Models\OrganizationalLeader::LEVELS as $val => $label)
                    <option value="{{ $val }}" @selected($activeLevel === $val)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Hali zote</option>
                <option value="active" @selected(request('status') === 'active')>Hai (Active)</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Wamesitishwa</option>
            </select>
            <div class="flex gap-2">
                <button class="flex-1 rounded-md bg-slate-700 px-3 py-2 text-sm text-white">Chuja</button>
                <a href="{{ route('leaders.create', array_filter(['level' => $activeLevel ?: null])) }}"
                   class="flex-1 rounded-md bg-sky-500 px-3 py-2 text-center text-sm font-semibold text-white hover:bg-sky-600">+ Ongeza</a>
            </div>
        </form>
    </x-card>

    <x-card title="Orodha ya Viongozi ({{ $leaders->total() }})">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-3 py-2">Jina Kamili</th>
                    <th class="px-3 py-2">Cheo / Nafasi</th>
                    <th class="px-3 py-2">Ngazi</th>
                    <th class="px-3 py-2">Kitengo Husika</th>
                    <th class="px-3 py-2">Simu / Barua pepe</th>
                    <th class="px-3 py-2">Muda wa Uongozi</th>
                    <th class="px-3 py-2">Hali</th>
                    <th class="px-3 py-2"></th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($leaders as $l)
                    <tr class="hover:bg-slate-50">
                        <td class="px-3 py-2">
                            <a href="{{ route('leaders.show', $l) }}" class="font-medium text-sky-700 hover:underline">{{ $l->full_name }}</a>
                            @if ($l->department)
                                <div class="text-xs text-slate-500">{{ $l->department }}</div>
                            @endif
                        </td>
                        <td class="px-3 py-2 font-medium">{{ $l->title }}</td>
                        <td class="px-3 py-2 text-xs">
                            <span class="rounded bg-slate-100 px-2 py-0.5 font-semibold text-slate-700">{{ $l->levelLabel() }}</span>
                        </td>
                        <td class="px-3 py-2">
                            @if ($l->unitUrl())
                                <a href="{{ $l->unitUrl() }}" class="text-sky-600 hover:underline">{{ $l->unitName() }}</a>
                            @else
                                {{ $l->unitName() }}
                            @endif
                        </td>
                        <td class="px-3 py-2 text-xs">
                            <div>{{ $l->phone ?: '—' }}</div>
                            <div class="text-slate-500">{{ $l->email }}</div>
                        </td>
                        <td class="px-3 py-2 text-xs text-slate-600">
                            {{ $l->term_start?->format('d/m/Y') ?? '—' }}
                            @if ($l->term_end) → {{ $l->term_end->format('d/m/Y') }} @endif
                        </td>
                        <td class="px-3 py-2"><x-status-badge :active="$l->is_active" /></td>
                        <td class="px-3 py-2 text-right whitespace-nowrap">
                            <a href="{{ route('leaders.show', $l) }}" class="text-xs text-sky-600 hover:underline">Maelezo</a>
                            @can('update', $l)
                                <a href="{{ route('leaders.edit', $l) }}" class="ml-2 text-xs text-slate-600 hover:underline">Hariri</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-3 py-6 text-center text-slate-500">Hakuna viongozi waliosajiliwa bado.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $leaders->links() }}</div>
    </x-card>
@endsection
