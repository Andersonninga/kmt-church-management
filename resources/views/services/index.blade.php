@extends('layouts.app')

@section('title', 'Kumbukumbu za Ibada / Church Services')

@section('content')
    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat label="Jumla ya Ibada" :value="number_format($totalServices)" />
        <x-stat label="Jumla ya Mahudhurio (Watu)" :value="number_format($totalAttendance)" color="violet" />
        <x-stat label="Jumla ya Sadaka Zote (TZS)" :value="number_format($totalOfferings, 2)" />
    </div>

    <x-card>
        <form method="GET" class="grid gap-3 md:grid-cols-6">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Tafuta ibada, mhubiri, tangazo…"
                   class="rounded-md border border-slate-300 px-3 py-2 text-sm md:col-span-2">
            <select name="level" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Ngazi zote (Jimbo & Tawi)</option>
                @foreach (App\Models\ChurchService::LEVELS as $val => $label)
                    <option value="{{ $val }}" @selected(request('level') === $val)>{{ $label }}</option>
                @endforeach
            </select>
            <input type="date" name="from" value="{{ request('from') }}" title="Kuanzia tarehe" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <input type="date" name="to" value="{{ request('to') }}" title="Hadi tarehe" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <div class="flex gap-2">
                <button class="flex-1 rounded-md bg-slate-700 px-3 py-2 text-sm text-white">Chuja</button>
                @can('create', App\Models\ChurchService::class)
                    <a href="{{ route('services.create') }}" class="flex-1 rounded-md bg-sky-500 px-3 py-2 text-center text-sm font-semibold text-white hover:bg-sky-600">+ Ibada</a>
                @endcan
            </div>
        </form>
    </x-card>

    <x-card title="Orodha ya Ibada ({{ $services->total() }})">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-3 py-2">Tarehe</th>
                    <th class="px-3 py-2">Ibada</th>
                    <th class="px-3 py-2">Ngazi / Kitengo</th>
                    <th class="px-3 py-2">Mhubiri</th>
                    <th class="px-3 py-2 text-right">Idadi ya Watu</th>
                    <th class="px-3 py-2 text-right">Jumla ya Sadaka (TZS)</th>
                    <th class="px-3 py-2"></th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($services as $s)
                    <tr class="hover:bg-slate-50">
                        <td class="px-3 py-2 whitespace-nowrap">{{ $s->service_date?->format('d/m/Y') }}</td>
                        <td class="px-3 py-2">
                            <a href="{{ route('services.show', $s) }}" class="font-medium text-sky-700 hover:underline">{{ $s->service_name }}</a>
                        </td>
                        <td class="px-3 py-2">
                            <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-700">{{ $s->levelLabel() }}</span>
                            @if ($s->unitUrl())
                                <a href="{{ $s->unitUrl() }}" class="ml-1 text-xs text-sky-600 hover:underline">{{ $s->unitName() }}</a>
                            @else
                                <span class="ml-1 text-xs">{{ $s->unitName() }}</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-xs">{{ $s->preacher ?: '—' }}</td>
                        <td class="px-3 py-2 text-right font-medium">{{ number_format($s->attendance_total) }}</td>
                        <td class="px-3 py-2 text-right font-semibold text-sky-700">{{ number_format((float) ($s->offerings_sum_amount ?? 0), 2) }}</td>
                        <td class="px-3 py-2 text-right whitespace-nowrap">
                            <a href="{{ route('services.show', $s) }}" class="text-xs text-sky-700 hover:underline">Maelezo</a>
                            @can('update', $s)
                                <a href="{{ route('services.edit', $s) }}" class="ml-2 text-xs text-slate-600 hover:underline">Hariri</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-3 py-6 text-center text-slate-500">Hakuna ibada zilizorekodiwa bado.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $services->links() }}</div>
    </x-card>
@endsection
