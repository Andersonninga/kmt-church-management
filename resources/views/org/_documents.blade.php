{{-- Registration documents. Expects $unit, $documents --}}
<x-card title="Hati za Usajili ({{ $documents->count() }})">
    @if ($documents->isEmpty())
        <p class="text-sm text-slate-500">Hakuna hati zilizopakiwa.</p>
    @else
        <ul class="divide-y divide-slate-100 text-sm">
            @foreach ($documents as $doc)
                <li class="flex items-center justify-between gap-3 py-2">
                    <div>
                        <a href="{{ route('documents.download', $doc) }}" class="font-medium text-sky-700 hover:underline">📄 {{ $doc->title }}</a>
                        <div class="text-xs text-slate-500">{{ $doc->typeLabel() }} · {{ $doc->humanSize() }} · {{ $doc->uploader?->name }} · {{ $doc->created_at->format('d/m/Y') }}</div>
                    </div>
                    @can('removeDocument', $unit)
                        <form method="POST" action="{{ route('documents.destroy', $doc) }}" onsubmit="return confirm('Ondoa hati hii? Kumbukumbu itabaki kwenye historia.')">
                            @csrf @method('DELETE')
                            <button class="text-xs text-red-600 hover:underline">Ondoa</button>
                        </form>
                    @endcan
                </li>
            @endforeach
        </ul>
    @endif

    @can('uploadDocument', $unit)
        <form method="POST" action="{{ route('documents.store', [$unit->unitType(), $unit->id]) }}" enctype="multipart/form-data"
              class="mt-4 grid gap-3 border-t border-slate-100 pt-4 md:grid-cols-2">
            @csrf
            <select name="document_type" required class="rounded-md border border-slate-300 px-2 py-1.5 text-sm">
                @foreach (config('kmt.document_types') as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <input name="title" placeholder="Kichwa cha hati (hiari)" class="rounded-md border border-slate-300 px-2 py-1.5 text-sm">
            <input name="document" type="file" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="text-sm md:col-span-2">
            <button class="rounded-md bg-sky-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-sky-600 md:col-span-2">Pakia Hati</button>
        </form>
    @endcan
</x-card>
