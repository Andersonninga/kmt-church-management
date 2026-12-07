{{-- Leaders card for a Diocese, Jimbo, or Tawi. Expects $unit, $leaders, $createParams --}}
<x-card title="Viongozi wa {{ $unit->unitLabel() }} ({{ $leaders->count() }})">
    <x-slot:actions>
        @if (Gate::allows('manageForUnit', [App\Models\OrganizationalLeader::class, $unit->unitType(), $unit]))
            <a href="{{ route('leaders.create', $createParams) }}"
               class="rounded-md bg-sky-500 px-3 py-1 text-xs font-semibold text-white hover:bg-sky-600">+ Ongeza Kiongozi</a>
        @endif
    </x-slot:actions>

    @if ($leaders->isEmpty())
        <p class="text-sm text-slate-500">Hakuna viongozi walioongezwa bado.</p>
    @else
        <ul class="divide-y divide-slate-100 text-sm">
            @foreach ($leaders as $l)
                <li class="flex items-center justify-between gap-2 py-2">
                    <div>
                        <a href="{{ route('leaders.show', $l) }}" class="font-medium text-sky-700 hover:underline">{{ $l->full_name }}</a>
                        <div class="text-xs text-slate-500">{{ $l->title }}{{ $l->department ? ' · '.$l->department : '' }}{{ $l->phone ? ' · '.$l->phone : '' }}</div>
                    </div>
                    <x-status-badge :active="$l->is_active" />
                </li>
            @endforeach
        </ul>
    @endif
</x-card>
