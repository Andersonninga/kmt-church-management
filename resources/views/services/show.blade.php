@extends('layouts.app')

@section('title', $service->service_name.' — '.$service->service_date?->format('d/m/Y'))

@section('breadcrumbs')
    <a href="{{ route('services.index') }}" class="hover:underline">Ibada</a> /
    {{ $service->levelLabel() }}: {{ $service->unitName() }} / {{ $service->service_date?->format('d/m/Y') }}
@endsection

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4 rounded-lg bg-white p-5 shadow-sm">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wide text-sky-600">{{ $service->levelLabel() }} · {{ $service->service_date?->format('d/m/Y') }}</div>
            <h2 class="text-2xl font-bold">{{ $service->service_name }}</h2>
            <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-600">
                @if ($service->unitUrl())
                    <a href="{{ $service->unitUrl() }}" class="font-medium text-sky-700 hover:underline">{{ $service->unitName() }}</a>
                @else
                    <span>{{ $service->unitName() }}</span>
                @endif
                @if ($service->preacher) · Mhubiri: {{ $service->preacher }} @endif
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @can('update', $service)
                <a href="{{ route('services.edit', $service) }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold hover:bg-slate-50">Hariri</a>
            @endcan
            @can('delete', $service)
                <form method="POST" action="{{ route('services.destroy', $service) }}" onsubmit="return confirm('Ondoa kumbukumbu ya ibada hii?')">
                    @csrf @method('DELETE')
                    <button class="rounded-md border border-red-300 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">Ondoa</button>
                </form>
            @endcan
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Jumla ya Watu Wazima" :value="number_format($service->attendance_adults)" color="slate" />
        <x-stat label="Jumla ya Watoto" :value="number_format($service->attendance_children)" color="violet" />
        <x-stat label="Jumla Kuu ya Watu" :value="number_format($service->attendance_total)" color="sky" />
        <x-stat label="Jumla ya Sadaka (TZS)" :value="number_format($totalOfferings, 2)" />
    </div>

    <x-card title="Masomo na Mahubiri">
        <dl class="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
            @if ($service->first_reading || $service->second_reading)
                <div><dt class="text-xs text-slate-500">Somo la Kwanza</dt><dd class="font-medium">{{ $service->first_reading ?: '—' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Somo la Pili</dt><dd class="font-medium">{{ $service->second_reading ?: '—' }}</dd></div>
            @else
                <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Somo la Biblia</dt><dd class="font-medium">{{ $service->scripture_reading ?: '—' }}</dd></div>
            @endif
            <div><dt class="text-xs text-slate-500">Mahubiri</dt><dd class="font-medium">{{ $service->sermon ?: '—' }}</dd></div>
            <div><dt class="text-xs text-slate-500">Mhubiri</dt><dd class="font-medium">{{ $service->preacher ?: '—' }}</dd></div>
        </dl>
    </x-card>

    <div class="grid gap-6 xl:grid-cols-2">
        <x-card title="Aina Zote za Sadaka (TZS {{ number_format($totalOfferings, 2) }})">
            @if ($service->offerings->isEmpty())
                <p class="text-sm text-slate-500">Hakuna sadaka zilizorekodiwa kwenye ibada hii.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                        <tr><th class="px-3 py-2">Aina ya Sadaka</th><th class="px-3 py-2">Maelezo</th><th class="px-3 py-2 text-right">Kiasi (TZS)</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                        @foreach ($service->offerings as $o)
                            <tr>
                                <td class="px-3 py-2 font-medium">{{ $o->offering_type }}</td>
                                <td class="px-3 py-2 text-xs text-slate-500">{{ $o->notes ?: '—' }}</td>
                                <td class="px-3 py-2 text-right font-semibold text-sky-700">{{ number_format((float) $o->amount, 2) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot class="border-t-2 border-slate-200 font-bold">
                        <tr>
                            <td colspan="2" class="px-3 py-2 text-right">Jumla Kuu</td>
                            <td class="px-3 py-2 text-right text-sky-700">{{ number_format($totalOfferings, 2) }}</td>
                        </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </x-card>

        <x-card title="Matangazo ya Siku Hiyo">
            @if ($service->announcements)
                <div class="whitespace-pre-line text-sm text-slate-700 leading-relaxed">{{ $service->announcements }}</div>
            @else
                <p class="text-sm text-slate-500">Hakuna matangazo yaliyorekodiwa kwa siku hii.</p>
            @endif

            @if ($service->notes)
                <div class="mt-4 border-t border-slate-100 pt-3">
                    <div class="text-xs font-semibold uppercase text-slate-500">Maelezo ya Ziada</div>
                    <p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $service->notes }}</p>
                </div>
            @endif

            <div class="mt-4 border-t border-slate-100 pt-3 text-xs text-slate-500">
                Imerekodiwa na {{ $service->recorder?->name ?? '—' }} · {{ $service->created_at?->format('d/m/Y H:i') }}
            </div>
        </x-card>
    </div>
@endsection
