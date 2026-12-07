{{-- Transfer list. Expects $transfers (collection) --}}
<x-card title="Uhamisho Unaohusika">
    @if ($transfers->isEmpty())
        <p class="text-sm text-slate-500">Hakuna maombi ya uhamisho.</p>
    @else
        <ul class="divide-y divide-slate-100 text-sm">
            @foreach ($transfers as $t)
                <li class="flex items-center justify-between gap-2 py-2">
                    <div>
                        <a href="{{ route('transfers.show', $t) }}" class="font-medium text-sky-700 hover:underline">
                            #{{ $t->id }} · {{ $t->unitTypeLabel() }} {{ $t->unit()?->name }}
                        </a>
                        <div class="text-xs text-slate-500">{{ $t->fromParent()?->name }} → {{ $t->toParent()?->name }} · {{ $t->requested_at?->format('d/m/Y') }}</div>
                    </div>
                    <span class="rounded-full px-2 py-0.5 text-xs {{ $t->status->color() }}">{{ $t->status->label() }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</x-card>
