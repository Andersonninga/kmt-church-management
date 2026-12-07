{{-- Projects card for a Diocese, Jimbo, or Tawi. Expects $unit, $projects --}}
<x-card title="Miradi ya {{ $unit->unitLabel() }} ({{ $projects->count() }})">
    <x-slot:actions>
        @if (Gate::allows('manageForUnit', [App\Models\OrganizationalProject::class, $unit->unitType(), $unit]))
            <a href="{{ route('projects.create') }}"
               class="rounded-md bg-sky-500 px-3 py-1 text-xs font-semibold text-white hover:bg-sky-600">+ Sajili Mradi</a>
        @endif
    </x-slot:actions>

    @if ($projects->isEmpty())
        <p class="text-sm text-slate-500">Hakuna miradi iliyosajiliwa bado.</p>
    @else
        <ul class="divide-y divide-slate-100 text-sm">
            @foreach ($projects as $p)
                <li class="flex items-center justify-between gap-2 py-2">
                    <div>
                        <a href="{{ route('projects.show', $p) }}" class="font-medium text-sky-700 hover:underline">{{ $p->name }}</a>
                        <div class="text-xs text-slate-500">{{ $p->statusLabel() }} · Mapato: TZS {{ number_format((float) ($p->revenues_sum_amount ?? 0), 2) }}</div>
                    </div>
                    <a href="{{ route('projects.show', $p) }}" class="text-xs text-sky-600 hover:underline">Angalia</a>
                </li>
            @endforeach
        </ul>
    @endif
</x-card>
