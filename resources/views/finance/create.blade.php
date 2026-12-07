@extends('layouts.app')

@section('title', 'Rekodi Muamala wa Fedha')

@section('content')
    @php
        $pre = $preselectedTawi ? App\Models\Tawi::query()->visibleTo(auth()->user())->with('jimbo')->find($preselectedTawi) : null;
        $preJimbo = ! $pre && $preselectedJimbo ? App\Models\Jimbo::query()->visibleTo(auth()->user())->find($preselectedJimbo) : null;
        $categories = config('kmt.finance_categories');
    @endphp
    <form method="POST" action="{{ route('finance.store') }}" class="mx-auto max-w-4xl space-y-6" x-data="{ type: @js(old('type', 'income')) }">
        @csrf
        <x-card title="Tawi au Jimbo">
            <p class="mb-3 text-xs text-slate-500">Chagua Tawi. Kama Jimbo halina Matawi, chagua Dayosisi na Jimbo kisha acha Tawi wazi.</p>
            <x-org-selector level="tawi" :required="false"
                            :diocese="$pre?->jimbo?->diocese_id ?? $preJimbo?->diocese_id"
                            :jimbo="$pre?->jimbo_id ?? $preJimbo?->id"
                            :tawi="$pre?->id" />
        </x-card>

        <x-card title="Muamala">
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Aina <span class="text-red-600">*</span></label>
                    <select name="type" x-model="type" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="income">Mapato (Income)</option>
                        <option value="expense">Matumizi (Expense)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Kundi <span class="text-red-600">*</span></label>
                    <input name="category" list="finance-categories" value="{{ old('category') }}" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <datalist id="finance-categories">
                        <template x-for="c in (type === 'income' ? @js($categories['income']) : @js($categories['expense']))" :key="c"><option :value="c"></option></template>
                    </datalist>
                </div>
                <x-field name="amount" type="number" step="0.01" min="0.01" label="Kiasi (TZS)" required />
                <x-field name="transaction_date" type="date" label="Tarehe" :value="today()" required />
                <x-field name="reference" label="Namba ya Kumbukumbu" />
                <div class="md:col-span-3">
                    <x-field name="description" type="textarea" label="Maelezo" />
                </div>
            </div>
        </x-card>

        <div class="flex justify-end gap-2">
            <a href="{{ route('finance.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Ghairi</a>
            <button class="rounded-md bg-sky-500 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-600">Hifadhi Muamala</button>
        </div>
    </form>
@endsection
