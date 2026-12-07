{{-- Departments card for a Diocese, Jimbo, or Tawi. Expects $unit, $departments, $createParams --}}
<x-card title="Idara za {{ $unit->unitLabel() }} ({{ $departments->count() }})">
    <x-slot:actions>
        @if (Gate::allows('manageForUnit', [App\Models\OrganizationalDepartment::class, $unit->unitType(), $unit]))
            <a href="{{ route('departments.create', $createParams) }}"
               class="rounded-md bg-sky-500 px-3 py-1 text-xs font-semibold text-white hover:bg-sky-600">+ Ongeza Idara</a>
        @endif
    </x-slot:actions>

    @if ($departments->isEmpty())
        <p class="text-sm text-slate-500">Hakuna idara zilizoongezwa bado.</p>
    @else
        <ul class="divide-y divide-slate-100 text-sm">
            @foreach ($departments as $dept)
                <li class="flex items-center justify-between gap-2 py-2">
                    <div>
                        <a href="{{ route('departments.show', $dept) }}" class="font-medium text-sky-700 hover:underline">{{ $dept->name }}</a>
                        <div class="text-xs text-slate-500">{{ $dept->leader_name ?: 'Hakuna kiongozi' }}{{ $dept->leader_phone ? ' · '.$dept->leader_phone : '' }}</div>
                    </div>
                    <x-status-badge :active="$dept->is_active" />
                </li>
            @endforeach
        </ul>
    @endif
</x-card>
