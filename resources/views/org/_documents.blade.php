{{-- Registration documents. Expects $unit, $documents --}}
<x-card title="Hati za Usajili ({{ $documents->count() }})">
    <div x-data="{ preview: null }">
        @if ($documents->isEmpty())
            <p class="text-sm text-slate-500">Hakuna hati zilizopakiwa.</p>
        @else
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ($documents as $doc)
                    @php
                        $previewPayload = [
                            'title' => $doc->title,
                            'url' => route('documents.view', $doc),
                            'downloadUrl' => route('documents.download', $doc),
                            'mime' => (string) $doc->mime_type,
                        ];
                    @endphp
                    <li class="flex flex-wrap items-center justify-between gap-3 py-2">
                        <div class="min-w-0">
                            <button type="button" @click="preview = @js($previewPayload)" class="font-medium text-sky-700 hover:underline text-left">📄 {{ $doc->title }}</button>
                            <div class="text-xs text-slate-500">{{ $doc->typeLabel() }} · {{ $doc->humanSize() }} · {{ $doc->uploader?->name }} · {{ $doc->created_at->format('d/m/Y') }}</div>
                        </div>
                        <div class="flex items-center gap-3 shrink-0">
                            <button type="button" @click="preview = @js($previewPayload)" class="text-xs font-medium text-sky-700 hover:underline">👁️ Angalia</button>
                            <a href="{{ route('documents.download', $doc) }}" class="text-xs text-slate-600 hover:underline">⬇️ Pakua</a>
                            @can('removeDocument', $unit)
                                <form method="POST" action="{{ route('documents.destroy', $doc) }}" onsubmit="return confirm('Ondoa hati hii? Kumbukumbu itabaki kwenye historia.')">
                                    @csrf @method('DELETE')
                                    <button class="text-xs text-red-600 hover:underline">Ondoa</button>
                                </form>
                            @endcan
                        </div>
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

        {{-- Inline Document Preview Modal --}}
        <div x-show="preview" x-cloak @keydown.escape.window="preview = null"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4">
            <div @click.outside="preview = null" class="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-xl bg-white shadow-2xl">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3">
                    <h4 class="truncate font-semibold text-slate-800" x-text="preview?.title"></h4>
                    <div class="flex items-center gap-3 text-xs">
                        <a :href="preview?.url" target="_blank" rel="noopener" class="font-medium text-sky-700 hover:underline">Fungua Tab Mpya</a>
                        <a :href="preview?.downloadUrl" class="rounded bg-sky-500 px-3 py-1.5 font-semibold text-white hover:bg-sky-600">⬇️ Pakua</a>
                        <button type="button" @click="preview = null" class="rounded border border-slate-300 px-2.5 py-1 text-slate-600 hover:bg-slate-50">✕ Funga</button>
                    </div>
                </div>
                <div class="flex-1 overflow-auto bg-slate-100 p-4 text-center">
                    <template x-if="preview && preview.mime && preview.mime.startsWith('image/')">
                        <img :src="preview.url" :alt="preview.title" class="mx-auto max-h-[70vh] rounded object-contain shadow">
                    </template>
                    <template x-if="preview && preview.mime === 'application/pdf'">
                        <iframe :src="preview.url" class="h-[70vh] w-full rounded border bg-white"></iframe>
                    </template>
                    <template x-if="preview && (!preview.mime || (!preview.mime.startsWith('image/') && preview.mime !== 'application/pdf'))">
                        <div class="py-12 text-sm text-slate-600">
                            <p class="mb-4">Aina hii ya faili haiwezi kuonyeshwa moja kwa moja kwenye kivinjari. Unaweza kuipakua ili kuifungua.</p>
                            <a :href="preview.downloadUrl" class="inline-block rounded-md bg-sky-500 px-4 py-2 font-semibold text-white hover:bg-sky-600">⬇️ Pakua Faili</a>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</x-card>
