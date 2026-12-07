@props(['title' => null, 'actions' => null])
<section {{ $attributes->merge(['class' => 'rounded-lg bg-white shadow-sm']) }}>
    @if ($title || $actions)
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">{{ $title }}</h2>
            @if ($actions)
                <div class="flex flex-wrap gap-2">{{ $actions }}</div>
            @endif
        </div>
    @endif
    <div class="p-5">{{ $slot }}</div>
</section>
