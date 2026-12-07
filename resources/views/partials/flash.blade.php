@foreach (['success' => 'border-sky-300 bg-sky-50 text-sky-700', 'info' => 'border-sky-300 bg-sky-50 text-sky-800', 'error' => 'border-red-300 bg-red-50 text-red-800'] as $key => $classes)
    @if (session($key))
        <div class="rounded-md border px-4 py-3 text-sm {{ $classes }}">{{ session($key) }}</div>
    @endif
@endforeach

@if ($errors->any())
    <div class="rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
        <div class="font-semibold">Tafadhali rekebisha makosa yafuatayo:</div>
        <ul class="mt-1 list-disc pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
