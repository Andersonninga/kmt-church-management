{{-- Activate / deactivate control. Expects $unit, $route (status route name) --}}
@if ($unit->is_active)
    <div x-data="{ open: false }" class="relative">
        <button type="button" @click="open = !open" class="rounded-md border border-red-300 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">Zima (Deactivate)</button>
        <form x-show="open" x-cloak @click.outside="open = false" method="POST" action="{{ route($route, $unit) }}"
              class="absolute right-0 z-10 mt-2 w-80 rounded-md border border-slate-200 bg-white p-4 shadow-lg">
            @csrf @method('PATCH')
            <label class="block text-xs font-medium text-slate-700">Sababu ya kuzima <span class="text-red-600">*</span></label>
            <textarea name="reason" rows="3" required maxlength="500" class="mt-1 w-full rounded-md border border-slate-300 px-2 py-1 text-sm"></textarea>
            <button class="mt-2 w-full rounded-md bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-700">Thibitisha Kuzima</button>
        </form>
    </div>
@else
    <form method="POST" action="{{ route($route, $unit) }}" onsubmit="return confirm('Washa kitengo hiki?')">
        @csrf @method('PATCH')
        <button class="rounded-md border border-sky-400 px-3 py-1.5 text-xs font-semibold text-sky-600 hover:bg-sky-50">Washa (Activate)</button>
    </form>
@endif
