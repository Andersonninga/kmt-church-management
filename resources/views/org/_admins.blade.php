{{-- Login accounts assigned to this unit. Expects $unit, $admins, $assignRole, $createParams --}}
<x-card title="Akaunti za Kuingia ({{ $admins->count() }})">
    <x-slot:actions>
        @if (auth()->user()->canAssign($assignRole, $unit))
            <a href="{{ route('users.create', $createParams) }}"
               class="rounded-md bg-sky-500 px-3 py-1 text-xs font-semibold text-white hover:bg-sky-600">+ Fungua Akaunti</a>
        @endif
    </x-slot:actions>

    @if ($admins->isEmpty())
        <p class="text-sm text-slate-500">Hakuna akaunti ya kuingia iliyofunguliwa bado kwa kitengo hiki.</p>
    @else
        <ul class="divide-y divide-slate-100 text-sm">
            @foreach ($admins as $adm)
                <li class="flex items-center justify-between gap-2 py-2">
                    <div>
                        <div class="font-medium">{{ $adm->name }}</div>
                        <div class="text-xs text-slate-500">{{ $adm->email }}</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <x-status-badge :active="$adm->is_active" />
                        @can('update', $adm)
                            <a href="{{ route('users.edit', $adm) }}" class="text-xs text-sky-600 hover:underline">Hariri</a>
                        @endcan
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-card>
