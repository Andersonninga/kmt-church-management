@extends('layouts.app')

@section('title', 'Miradi ya Kanisa / Projects')

@section('content')
    @php
        $user = auth()->user();
        $tabs = ['' => ['label' => 'Yote', 'count' => $counts['all']]];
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

    @if ($user->isNational())
        <div class="rounded-md border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
            <strong>KMT Baraza Kuu:</strong> Unaona miradi yote ya Dayosisi, Majimbo na Matawi pamoja na shughuli zake na mapato yake (kusoma tu — huwezi kuhariri miradi ya ngazi nyingine).
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <x-stat label="Jumla ya Miradi" :value="number_format($counts['all'])" />
        <x-stat label="Jumla ya Mapato ya Miradi (TZS)" :value="number_format($totalRevenue, 2)" color="sky" />
        <x-stat label="Miradi ya KMT / Dayosisi / Jimbo / Tawi" :value="$counts['national'].' / '.$counts['diocese'].' / '.$counts['jimbo'].' / '.$counts['tawi']" color="violet" />
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach ($tabs as $key => $tab)
            <a href="{{ route('projects.index', array_filter(['level' => $key ?: null, 'status' => request('status'), 'q' => request('q')])) }}"
               class="rounded-full px-4 py-1.5 text-sm font-medium {{ $activeLevel === $key ? 'bg-sky-500 text-white' : 'bg-white text-slate-700 shadow-sm hover:bg-slate-50' }}">
                {{ $tab['label'] }} <span class="ml-1 text-xs opacity-75">({{ $tab['count'] }})</span>
            </a>
        @endforeach
    </div>

    <x-card>
        <form method="GET" class="grid gap-3 md:grid-cols-5">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Tafuta jina la mradi, kundi, msimamizi…"
                   class="rounded-md border border-slate-300 px-3 py-2 text-sm md:col-span-2">
            <select name="level" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Ngazi zote</option>
                @foreach (App\Models\OrganizationalProject::LEVELS as $val => $label)
                    <option value="{{ $val }}" @selected($activeLevel === $val)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Hali zote</option>
                @foreach (App\Models\OrganizationalProject::STATUSES as $val => $label)
                    <option value="{{ $val }}" @selected(request('status') === $val)>{{ $label }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button class="flex-1 rounded-md bg-slate-700 px-3 py-2 text-sm text-white">Chuja</button>
                @if ($canCreate)
                    <a href="{{ route('projects.create') }}"
                       class="flex-1 rounded-md bg-sky-500 px-3 py-2 text-center text-sm font-semibold text-white hover:bg-sky-600">+ Mradi</a>
                @endif
            </div>
        </form>
    </x-card>

    <x-card title="Orodha ya Miradi ({{ $projects->total() }})">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-3 py-2">Mradi</th>
                    <th class="px-3 py-2">Ngazi / Kitengo</th>
                    <th class="px-3 py-2">Idara</th>
                    <th class="px-3 py-2 text-right">Shughuli</th>
                    <th class="px-3 py-2 text-right">Mapato (TZS)</th>
                    <th class="px-3 py-2">Hali</th>
                    <th class="px-3 py-2"></th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($projects as $p)
                    <tr class="hover:bg-slate-50">
                        <td class="px-3 py-2">
                            <a href="{{ route('projects.show', $p) }}" class="font-medium text-sky-700 hover:underline">{{ $p->name }}</a>
                            @if ($p->category) <div class="text-xs text-slate-500">{{ $p->category }}</div> @endif
                        </td>
                        <td class="px-3 py-2">
                            <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-700">{{ $p->levelLabel() }}</span>
                            <div class="text-xs text-slate-600">
                                @if ($p->unitUrl())
                                    <a href="{{ $p->unitUrl() }}" class="text-sky-600 hover:underline">{{ $p->unitName() }}</a>
                                @else
                                    {{ $p->unitName() }}
                                @endif
                            </div>
                        </td>
                        <td class="px-3 py-2 text-xs">{{ $p->department?->name ?? '—' }}</td>
                        <td class="px-3 py-2 text-right">{{ $p->activities_count }}</td>
                        <td class="px-3 py-2 text-right font-medium text-sky-600">{{ number_format((float) ($p->revenues_sum_amount ?? 0), 2) }}</td>
                        <td class="px-3 py-2 text-xs">{{ $p->statusLabel() }}</td>
                        <td class="px-3 py-2 text-right whitespace-nowrap">
                            <a href="{{ route('projects.show', $p) }}" class="text-xs text-sky-600 hover:underline">Angalia</a>
                            @can('update', $p)
                                <a href="{{ route('projects.edit', $p) }}" class="ml-2 text-xs text-slate-600 hover:underline">Hariri</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-3 py-6 text-center text-slate-500">Hakuna miradi iliyosajiliwa bado.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $projects->links() }}</div>
    </x-card>
@endsection
