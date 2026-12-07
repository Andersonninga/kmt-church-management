{{-- Recent church services card for a Jimbo or Tawi. Expects $unit, $services, $createParams --}}
<x-card title="Kumbukumbu za Ibada ({{ $services->count() }})">
    <x-slot:actions>
        @if (Gate::allows('manageForUnit', [App\Models\ChurchService::class, $unit->unitType(), $unit]))
            <a href="{{ route('services.create', $createParams) }}"
               class="rounded-md bg-sky-500 px-3 py-1 text-xs font-semibold text-white hover:bg-sky-600">+ Rekodi Ibada</a>
        @endif
    </x-slot:actions>

    @if ($services->isEmpty())
        <p class="text-sm text-slate-500">Hakuna ibada zilizorekodiwa bado.</p>
    @else
        <ul class="divide-y divide-slate-100 text-sm">
            @foreach ($services as $s)
                <li class="flex items-center justify-between gap-2 py-2">
                    <div>
                        <a href="{{ route('services.show', $s) }}" class="font-medium text-sky-700 hover:underline">{{ $s->service_name }}</a>
                        <div class="text-xs text-slate-500">{{ $s->service_date?->format('d/m/Y') }} · Watu: {{ number_format($s->attendance_total) }} · Sadaka: TZS {{ number_format((float) ($s->offerings_sum_amount ?? 0), 2) }}</div>
                    </div>
                    <a href="{{ route('services.show', $s) }}" class="text-xs text-sky-700 hover:underline">Angalia</a>
                </li>
            @endforeach
        </ul>
    @endif
</x-card>
