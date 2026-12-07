@extends('layouts.app')

@section('title', 'Ombi la Uhamisho #'.$transfer->id)

@section('breadcrumbs')
    <a href="{{ route('transfers.index') }}" class="hover:underline">Uhamisho</a> / #{{ $transfer->id }}
@endsection

@section('content')
    @php
        $unit = $transfer->unit();
        $unitRoute = $transfer->isJimboTransfer() ? 'majimbo.show' : 'tawis.show';
    @endphp

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-card title="Taarifa za Ombi">
                <x-slot:actions>
                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $transfer->status->color() }}">{{ $transfer->status->label() }}</span>
                </x-slot:actions>

                <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-slate-500">{{ $transfer->unitTypeLabel() }} linalohamishwa</dt>
                        <dd class="text-lg font-semibold">
                            @if ($unit && auth()->user()->can('view', $unit))
                                <a href="{{ route($unitRoute, $unit) }}" class="text-sky-700 hover:underline">{{ $unit->name }}</a>
                            @else
                                {{ $unit?->name }}
                            @endif
                            <span class="font-mono text-xs text-slate-500">{{ $unit?->code }}</span>
                        </dd>
                    </div>
                    <div class="rounded-md bg-slate-50 p-3">
                        <dt class="text-xs text-slate-500">Mzazi wa Awali (Previous parent)</dt>
                        <dd class="font-semibold">{{ $transfer->fromParent()?->name }}</dd>
                        @unless ($transfer->isJimboTransfer())
                            <dd class="text-xs text-slate-500">Dayosisi: {{ $transfer->fromDiocese?->name }}</dd>
                        @endunless
                    </div>
                    <div class="rounded-md bg-sky-50 p-3">
                        <dt class="text-xs text-slate-500">Mzazi Mpya (New parent)</dt>
                        <dd class="font-semibold">{{ $transfer->toParent()?->name }}</dd>
                        @unless ($transfer->isJimboTransfer())
                            <dd class="text-xs text-slate-500">Dayosisi: {{ $transfer->toDiocese?->name }}</dd>
                        @endunless
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-slate-500">Sababu ya Uhamisho</dt>
                        <dd class="whitespace-pre-line">{{ $transfer->reason }}</dd>
                    </div>
                    <div><dt class="text-xs text-slate-500">Ameomba</dt><dd>{{ $transfer->requester?->name }} · {{ $transfer->requested_at?->format('d/m/Y H:i') }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Aliyeshughulikia</dt><dd>{{ $transfer->reviewer?->name ?? '—' }} {{ $transfer->reviewed_at ? '· '.$transfer->reviewed_at->format('d/m/Y H:i') : '' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Tarehe ya Uhamisho</dt><dd>{{ $transfer->transferred_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Ngazi ya Idhini</dt><dd>{{ $transfer->isJimboTransfer() || ! $transfer->isWithinOneDiocese() ? 'Utawala wa Taifa (KMT)' : 'Msimamizi wa Dayosisi au Taifa' }}</dd></div>
                    @if ($transfer->review_notes)
                        <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Maelezo ya Uamuzi</dt><dd class="whitespace-pre-line">{{ $transfer->review_notes }}</dd></div>
                    @endif
                </dl>
            </x-card>

            <x-card title="Historia ya Ombi Hili">
                <ol class="space-y-2 text-sm">
                    @forelse ($transfer->historyEntries->sortBy('id') as $entry)
                        <li><span class="text-xs text-slate-500">{{ $entry->created_at?->format('d/m/Y H:i') }} · {{ $entry->user?->name ?? 'Mfumo' }}</span><br>{{ $entry->description }}</li>
                    @empty
                        <li class="text-slate-500">Hakuna kumbukumbu.</li>
                    @endforelse
                </ol>
            </x-card>
        </div>

        <div class="space-y-6">
            @can('approve', $transfer)
                <x-card title="Idhinisha Uhamisho">
                    <form method="POST" action="{{ route('transfers.approve', $transfer) }}" class="space-y-3" onsubmit="return confirm('Idhinisha uhamisho huu? Muundo wa kanisa utabadilika.')">
                        @csrf
                        <textarea name="review_notes" rows="2" placeholder="Maelezo (hiari)" class="w-full rounded-md border border-slate-300 px-2 py-1 text-sm"></textarea>
                        <button class="w-full rounded-md bg-sky-500 px-3 py-2 text-sm font-semibold text-white hover:bg-sky-600">Idhinisha</button>
                    </form>
                </x-card>
            @endcan
            @can('reject', $transfer)
                <x-card title="Kataa Ombi">
                    <form method="POST" action="{{ route('transfers.reject', $transfer) }}" class="space-y-3">
                        @csrf
                        <textarea name="review_notes" rows="2" required minlength="5" placeholder="Sababu ya kukataa (lazima)" class="w-full rounded-md border border-slate-300 px-2 py-1 text-sm"></textarea>
                        <button class="w-full rounded-md bg-red-600 px-3 py-2 text-sm font-semibold text-white hover:bg-red-700">Kataa</button>
                    </form>
                </x-card>
            @endcan
            @can('cancel', $transfer)
                <x-card title="Sitisha Ombi">
                    <form method="POST" action="{{ route('transfers.cancel', $transfer) }}" onsubmit="return confirm('Sitisha ombi hili?')">
                        @csrf
                        <button class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50">Sitisha Ombi</button>
                    </form>
                </x-card>
            @endcan
            @if ($transfer->isPending() && auth()->user()->cannot('approve', $transfer))
                <div class="rounded-md border border-amber-300 bg-amber-50 p-4 text-sm text-amber-800">
                    Ombi hili linasubiri idhini ya {{ $transfer->isJimboTransfer() || ! $transfer->isWithinOneDiocese() ? 'Utawala wa Taifa (KMT)' : 'Msimamizi wa Dayosisi' }}.
                    @if ((int) $transfer->requested_by === auth()->id()) Huwezi kuidhinisha ombi uliloliwasilisha mwenyewe. @endif
                </div>
            @endif
        </div>
    </div>
@endsection
