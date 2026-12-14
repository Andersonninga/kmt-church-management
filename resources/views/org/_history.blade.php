{{-- Organizational history. Expects $history (paginator), optional $historyTitle --}}
<x-card :title="$historyTitle ?? 'Historia Kamili'">
    @if ($history->isEmpty())
        <p class="text-sm text-slate-500">Hakuna historia bado.</p>
    @else
        <ol class="relative border-l border-slate-200 pl-5 text-sm">
            @foreach ($history as $entry)
                <li class="mb-4">
                    <span class="absolute -left-1.5 mt-1.5 h-3 w-3 rounded-full border border-white bg-sky-500"></span>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-700">{{ $entry->eventLabel() }}</span>
                        <span class="text-xs text-slate-500">{{ $entry->created_at?->format('d/m/Y H:i') }} · {{ $entry->user?->name ?? 'Mfumo' }}</span>
                        @if ($entry->transfer_id)
                            <a href="{{ route('transfers.show', $entry->transfer_id) }}" class="text-xs text-sky-600 hover:underline">ombi #{{ $entry->transfer_id }}</a>
                        @endif
                    </div>
                    <p class="mt-1 text-slate-700">{{ $entry->description }}</p>
                    @if ($entry->event === 'updated' && $entry->new_values)
                        <details class="mt-1 text-xs">
                            <summary class="cursor-pointer text-slate-500">Mabadiliko</summary>
                            <div class="overflow-x-auto">
                                <table class="mt-1 text-xs">
                                    @foreach ($entry->new_values as $field => $newValue)
                                        <tr>
                                            <td class="pr-3 font-medium text-slate-600">{{ $field }}</td>
                                            <td class="pr-3 text-red-700 line-through">{{ is_scalar($entry->old_values[$field] ?? null) ? $entry->old_values[$field] : '—' }}</td>
                                            <td class="text-sky-600">{{ is_scalar($newValue) ? $newValue : json_encode($newValue) }}</td>
                                        </tr>
                                    @endforeach
                                </table>
                            </div>
                        </details>
                    @endif
                </li>
            @endforeach
        </ol>
        <div class="mt-2">{{ $history->links() }}</div>
    @endif
</x-card>
