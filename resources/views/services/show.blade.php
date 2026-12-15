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

    @if ($service->people->isNotEmpty())
        <x-card title="Wageni, Waliobatizwa na Waliokaribishwa ({{ $service->people->count() }})">
            <div class="grid gap-6 lg:grid-cols-3">
                @foreach (App\Models\ChurchServicePerson::CATEGORIES as $catKey => $catLabel)
                    @php $group = $service->people->where('category', $catKey); @endphp
                    @if ($group->isNotEmpty())
                        <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-4">
                            <h4 class="mb-3 text-xs font-semibold uppercase tracking-wide text-sky-700">{{ $catLabel }} ({{ $group->count() }})</h4>
                            <ul class="space-y-2.5 text-sm">
                                @foreach ($group as $p)
                                    <li class="rounded border border-slate-200 bg-white p-2.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-semibold text-slate-800">{{ $p->fullName() }}</span>
                                            <span class="text-[11px] font-mono text-sky-700">{{ $p->member?->membership_number }}</span>
                                        </div>
                                        <div class="mt-1 text-xs text-slate-500">
                                            {{ $p->gender === 'male' ? 'Me' : 'Ke' }}
                                            @if ($p->phone) · {{ $p->phone }} @endif
                                            @if ($p->origin) · {{ $p->origin }} @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach
            </div>
        </x-card>
    @endif

    @if ($service->photos->isNotEmpty())
        <x-card title="Picha za Matukio ya Ibada ({{ $service->photos->count() }})">
            <div x-data="{ activePhoto: null }">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($service->photos as $photo)
                        @php
                            $photoData = [
                                'url' => route('services.photos.view', [$service, $photo]),
                                'downloadUrl' => route('services.photos.download', [$service, $photo]),
                                'caption' => $photo->caption ?: $photo->original_name,
                            ];
                        @endphp
                        <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
                            <button type="button" @click="activePhoto = @js($photoData)" class="block w-full overflow-hidden bg-slate-100">
                                <img src="{{ $photoData['url'] }}" alt="{{ $photoData['caption'] }}"
                                     class="h-48 w-full object-cover transition hover:scale-105">
                            </button>
                            <div class="p-3">
                                <p class="text-sm font-medium text-slate-800">{{ $photo->caption ?: 'Picha ya tukio la ibada' }}</p>
                                <div class="mt-2 flex items-center justify-between text-xs text-slate-500">
                                    <span>{{ $photo->humanSize() }}</span>
                                    <div class="flex gap-3">
                                        <button type="button" @click="activePhoto = @js($photoData)" class="text-sky-700 hover:underline">👁️ Angalia</button>
                                        <a href="{{ $photoData['downloadUrl'] }}" class="text-slate-600 hover:underline">⬇️ Pakua</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Photo Lightbox Modal --}}
                <div x-show="activePhoto" x-cloak @keydown.escape.window="activePhoto = null"
                     class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
                    <div @click.outside="activePhoto = null" class="max-w-3xl w-full overflow-hidden rounded-xl bg-white shadow-2xl">
                        <div class="flex items-center justify-between gap-2 border-b border-slate-200 px-4 py-3">
                            <span class="truncate font-semibold text-slate-800" x-text="activePhoto?.caption"></span>
                            <div class="flex items-center gap-3 text-xs">
                                <a :href="activePhoto?.downloadUrl" class="rounded bg-sky-500 px-3 py-1.5 font-semibold text-white hover:bg-sky-600">⬇️ Pakua</a>
                                <button type="button" @click="activePhoto = null" class="rounded border border-slate-300 px-2.5 py-1 text-slate-600 hover:bg-slate-50">✕ Funga</button>
                            </div>
                        </div>
                        <div class="bg-slate-900 p-4 text-center">
                            <img :src="activePhoto?.url" :alt="activePhoto?.caption" class="mx-auto max-h-[75vh] rounded object-contain">
                        </div>
                    </div>
                </div>
            </div>
        </x-card>
    @endif
@endsection
