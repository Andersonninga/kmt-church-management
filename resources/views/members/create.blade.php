@extends('layouts.app')

@section('title', 'Sajili Mshirika')

@section('content')
    @php
        $pre = $preselectedTawi ? App\Models\Tawi::query()->visibleTo(auth()->user())->with('jimbo')->find($preselectedTawi) : null;
        $preJimbo = ! $pre && $preselectedJimbo ? App\Models\Jimbo::query()->visibleTo(auth()->user())->find($preselectedJimbo) : null;
    @endphp
    <form method="POST" action="{{ route('members.store') }}" class="mx-auto max-w-4xl space-y-6">
        @csrf
        <x-card title="Tawi au Jimbo la Mshirika">
            <p class="mb-3 text-xs text-slate-500">Chagua Tawi la mshirika. Kama Jimbo halina Matawi, chagua Dayosisi na Jimbo kisha acha Tawi wazi.</p>
            <x-org-selector level="tawi" :required="false"
                            :diocese="$pre?->jimbo?->diocese_id ?? $preJimbo?->diocese_id"
                            :jimbo="$pre?->jimbo_id ?? $preJimbo?->id"
                            :tawi="$pre?->id" />
        </x-card>

        <x-card title="Taarifa za Mshirika">
            <div class="grid gap-4 md:grid-cols-3">
                <x-field name="first_name" label="Jina la Kwanza" required />
                <x-field name="middle_name" label="Jina la Kati" />
                <x-field name="last_name" label="Jina la Ukoo" required />
                <div>
                    <label for="gender" class="block text-sm font-medium text-slate-700">Jinsia <span class="text-red-600">*</span></label>
                    <select id="gender" name="gender" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">— Chagua —</option>
                        <option value="male" @selected(old('gender') === 'male')>Me (Male)</option>
                        <option value="female" @selected(old('gender') === 'female')>Ke (Female)</option>
                    </select>
                </div>
                <x-field name="date_of_birth" type="date" label="Tarehe ya Kuzaliwa" />
                <x-field name="joined_on" type="date" label="Tarehe ya Kujiunga" />
                <x-field name="phone" label="Simu" />
            </div>
        </x-card>

        <div class="flex justify-end gap-2">
            <a href="{{ route('members.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Ghairi</a>
            <button class="rounded-md bg-sky-500 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-600">Sajili Mshirika</button>
        </div>
    </form>
@endsection
