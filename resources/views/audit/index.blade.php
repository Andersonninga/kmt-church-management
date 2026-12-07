@extends('layouts.app')

@section('title', 'Kumbukumbu za Ukaguzi / Audit Log')

@section('content')
    <x-card>
        <form method="GET" class="flex flex-wrap gap-3">
            <select name="action" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Vitendo vyote</option>
                @foreach (['diocese' => 'Dayosisi', 'jimbo' => 'Jimbo', 'tawi' => 'Tawi', 'user' => 'Watumiaji', 'auth' => 'Kuingia/Kutoka', 'member' => 'Washirika', 'finance' => 'Fedha'] as $prefix => $label)
                    <option value="{{ $prefix }}" @selected(request('action') === $prefix)>{{ $label }}</option>
                @endforeach
            </select>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Tafuta maelezo" class="flex-1 rounded-md border border-slate-300 px-3 py-2 text-sm">
            <button class="rounded-md bg-slate-700 px-4 py-2 text-sm text-white">Chuja</button>
        </form>
    </x-card>

    <x-card title="Kumbukumbu ({{ $logs->total() }})">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr><th class="px-3 py-2">Wakati</th><th class="px-3 py-2">Mtumiaji</th><th class="px-3 py-2">Kitendo</th><th class="px-3 py-2">Maelezo</th><th class="px-3 py-2">IP</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr class="align-top">
                        <td class="whitespace-nowrap px-3 py-2 text-xs">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                        <td class="px-3 py-2">{{ $log->user?->name ?? 'Mfumo' }}</td>
                        <td class="px-3 py-2 font-mono text-xs">{{ $log->action }}</td>
                        <td class="px-3 py-2">
                            {{ $log->description }}
                            @if ($log->old_values || $log->new_values)
                                <details class="mt-1 text-xs">
                                    <summary class="cursor-pointer text-slate-500">Data</summary>
                                    <pre class="mt-1 overflow-x-auto rounded bg-slate-50 p-2">{{ json_encode(['kabla' => $log->old_values, 'baada' => $log->new_values], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                </details>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-xs">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-3 py-6 text-center text-slate-500">Hakuna kumbukumbu.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $logs->links() }}</div>
    </x-card>
@endsection
