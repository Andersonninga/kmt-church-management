@extends('layouts.app')

@section('title', 'Uhamisho wa Vitengo / Organizational Transfers')

@section('content')
    <x-card>
        <form method="GET" class="flex flex-wrap gap-3">
            <select name="status" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Hali zote</option>
                @foreach (App\Http\Controllers\TransferController::statusOptions() as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="type" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Aina zote</option>
                <option value="tawi" @selected(request('type') === 'tawi')>Tawi → Jimbo jingine</option>
                <option value="jimbo" @selected(request('type') === 'jimbo')>Jimbo → Dayosisi nyingine</option>
            </select>
            <button class="rounded-md bg-slate-700 px-4 py-2 text-sm text-white">Chuja</button>
        </form>
        <p class="mt-3 text-xs text-slate-500">Kuomba uhamisho, fungua ukurasa wa Tawi au Jimbo husika kisha bofya “Omba Uhamisho”. Muundo haubadiliki hadi ombi liidhinishwe.</p>
    </x-card>

    <x-card title="Maombi ya Uhamisho ({{ $transfers->total() }})">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-3 py-2">#</th><th class="px-3 py-2">Kitengo</th><th class="px-3 py-2">Kutoka</th><th class="px-3 py-2">Kwenda</th>
                    <th class="px-3 py-2">Ameomba</th><th class="px-3 py-2">Tarehe</th><th class="px-3 py-2">Hali</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($transfers as $t)
                    <tr class="hover:bg-slate-50">
                        <td class="px-3 py-2"><a href="{{ route('transfers.show', $t) }}" class="text-sky-700 hover:underline">#{{ $t->id }}</a></td>
                        <td class="px-3 py-2"><span class="text-xs text-slate-500">{{ $t->unitTypeLabel() }}</span> <a href="{{ route('transfers.show', $t) }}" class="font-medium hover:underline">{{ $t->unit()?->name }}</a></td>
                        <td class="px-3 py-2">{{ $t->fromParent()?->name }}</td>
                        <td class="px-3 py-2">{{ $t->toParent()?->name }}</td>
                        <td class="px-3 py-2">{{ $t->requester?->name }}</td>
                        <td class="px-3 py-2">{{ $t->requested_at?->format('d/m/Y') }}</td>
                        <td class="px-3 py-2"><span class="rounded-full px-2 py-0.5 text-xs {{ $t->status->color() }}">{{ $t->status->label() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-3 py-6 text-center text-slate-500">Hakuna maombi ya uhamisho.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $transfers->links() }}</div>
    </x-card>
@endsection
