{{-- Details card for any organizational unit. Expects $unit, $leaderLabel --}}
<x-card title="Taarifa za Usajili">
    <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
        <div><dt class="text-xs text-slate-500">Namba ya Usajili</dt><dd class="font-mono font-semibold">{{ $unit->code }}</dd></div>
        <div><dt class="text-xs text-slate-500">Tarehe ya Usajili</dt><dd>{{ $unit->registration_date?->format('d/m/Y') }}</dd></div>
        <div><dt class="text-xs text-slate-500">Mkoa / Wilaya</dt><dd>{{ $unit->region }} / {{ $unit->district }}</dd></div>
        <div><dt class="text-xs text-slate-500">Eneo</dt><dd>{{ $unit->location ?: '—' }}</dd></div>
        <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Anwani</dt><dd>{{ $unit->physical_address ?: '—' }} @if ($unit->postal_address)<span class="text-slate-500">· {{ $unit->postal_address }}</span>@endif</dd></div>
        <div><dt class="text-xs text-slate-500">Simu</dt><dd>{{ $unit->phone ?: '—' }}</dd></div>
        <div><dt class="text-xs text-slate-500">Barua pepe</dt><dd>{{ $unit->email ?: '—' }}</dd></div>
        @if ($unit->latitude && $unit->longitude)
            <div class="sm:col-span-2"><dt class="text-xs text-slate-500">GPS</dt>
                <dd><a class="text-sky-600 hover:underline" target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat={{ $unit->latitude }}&mlon={{ $unit->longitude }}#map=15/{{ $unit->latitude }}/{{ $unit->longitude }}">{{ $unit->latitude }}, {{ $unit->longitude }}</a></dd></div>
        @endif
        <div class="sm:col-span-2 border-t border-slate-100 pt-3"><dt class="text-xs text-slate-500">{{ $leaderLabel }}</dt>
            <dd class="font-medium">{{ trim(($unit->leader_title ? $unit->leader_title.' ' : '').($unit->leader_name ?? '')) ?: '—' }}</dd>
            <dd class="text-xs text-slate-500">{{ collect([$unit->leader_phone, $unit->leader_email])->filter()->implode(' · ') }}</dd>
        </div>
        <div class="sm:col-span-2 border-t border-slate-100 pt-3 text-xs text-slate-500">
            Imesajiliwa na {{ $unit->creator?->name ?? '—' }} ({{ $unit->created_at?->format('d/m/Y H:i') }})
            · Imesasishwa na {{ $unit->updater?->name ?? '—' }} ({{ $unit->updated_at?->format('d/m/Y H:i') }})
            @if (! $unit->is_active && $unit->status_reason)
                <div class="mt-1 text-red-700">Sababu ya kuzimwa: {{ $unit->status_reason }} ({{ $unit->status_changed_at?->format('d/m/Y') }})</div>
            @endif
        </div>
    </dl>
</x-card>
