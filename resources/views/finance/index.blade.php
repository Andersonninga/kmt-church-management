@extends('layouts.app')

@section('title', 'Fedha / Financial Management')

@section('content')
    <x-card>
        <form method="GET" class="space-y-3">
            <x-org-selector level="tawi" :required="false" :diocese="request('diocese_id')" :jimbo="request('jimbo_id')" :tawi="request('tawi_id')" />
            <div class="flex flex-wrap gap-3">
                <select name="type" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Mapato na Matumizi</option>
                    <option value="income" @selected(request('type') === 'income')>Mapato</option>
                    <option value="expense" @selected(request('type') === 'expense')>Matumizi</option>
                </select>
                <button class="rounded-md bg-slate-700 px-4 py-2 text-sm text-white">Chuja</button>
                @if (auth()->user()->recordsForOwnUnit())<a href="{{ route('finance.create', array_filter(['tawi_id' => request('tawi_id')])) }}" class="rounded-md bg-sky-500 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-600">+ Rekodi Muamala</a>@endif
            </div>
        </form>
    </x-card>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat label="Mapato (TZS)" :value="number_format($income, 2)" />
        <x-stat label="Matumizi (TZS)" :value="number_format($expense, 2)" color="red" />
        <x-stat label="Salio (TZS)" :value="number_format($income - $expense, 2)" color="sky" />
    </div>

    <x-card title="Miamala ({{ $transactions->total() }})">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr><th class="px-3 py-2">Tarehe</th><th class="px-3 py-2">Tawi</th><th class="px-3 py-2">Aina</th><th class="px-3 py-2">Kundi</th><th class="px-3 py-2">Kumbukumbu</th><th class="px-3 py-2 text-right">Kiasi (TZS)</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($transactions as $tx)
                    <tr>
                        <td class="px-3 py-2">{{ $tx->transaction_date?->format('d/m/Y') }}</td>
                        <td class="px-3 py-2">{{ $tx->unitName() }}</td>
                        <td class="px-3 py-2">{{ $tx->type === 'income' ? 'Mapato' : 'Matumizi' }}</td>
                        <td class="px-3 py-2">{{ $tx->category }}</td>
                        <td class="px-3 py-2 text-xs">{{ $tx->reference }}</td>
                        <td class="px-3 py-2 text-right {{ $tx->type === 'income' ? 'text-sky-600' : 'text-red-700' }}">{{ number_format((float) $tx->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-3 py-6 text-center text-slate-500">Hakuna miamala.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $transactions->links() }}</div>
    </x-card>
@endsection
