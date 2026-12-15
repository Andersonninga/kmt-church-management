@extends('layouts.app')

@section('title', 'Sajili Mshirika')

@section('content')
    @php
        $pre = $preselectedTawi ? App\Models\Tawi::query()->visibleTo(auth()->user())->with('jimbo')->find($preselectedTawi) : null;
        $preJimbo = ! $pre && $preselectedJimbo ? App\Models\Jimbo::query()->visibleTo(auth()->user())->find($preselectedJimbo) : null;
    @endphp
    <form method="POST" action="{{ route('members.store') }}" class="mx-auto max-w-4xl space-y-6" x-data="{ origin: @js(old('membership_origin', '')) }">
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
                <x-field name="membership_number" label="Namba ya Mshirika / Kadi (hiari)"
                         hint="Acha wazi mfumo utoe moja kwa moja mf. D01-J01-0001." />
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

                <div>
                    <label for="membership_origin" class="block text-sm font-medium text-slate-700">Namna Alivyojiunga</label>
                    <select id="membership_origin" name="membership_origin" x-model="origin" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">— Chagua (hiari) —</option>
                        @foreach (App\Models\Member::ORIGINS as $key => $label)
                            @if ($key !== 'visitor')
                                <option value="{{ $key }}" @selected(old('membership_origin') === $key)>{{ $label }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <div x-show="origin === 'other'" x-cloak class="md:col-span-2">
                    <label for="membership_origin_other" class="block text-sm font-medium text-slate-700">
                        Eleza Nyingineyo <span class="text-red-600">*</span>
                    </label>
                    <input id="membership_origin_other" name="membership_origin_other" type="text" value="{{ old('membership_origin_other') }}"
                           :required="origin === 'other'" placeholder="Andika namna alivyopokelewa / alivyotoka"
                           class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                </div>

                <x-field name="skills" label="Fani / Ujuzi (Skills)" hint="Mf. Mwalimu, Fundi Ujenzi, Dereva, IT, Daktari, Mhasibu" />

                <div>
                    <label for="employment_status" class="block text-sm font-medium text-slate-700">Hali ya Ajira</label>
                    <select id="employment_status" name="employment_status" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">— Chagua (hiari) —</option>
                        @foreach (App\Models\Member::EMPLOYMENT_STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected(old('employment_status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </x-card>

        <div class="flex justify-end gap-2">
            <a href="{{ route('members.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Ghairi</a>
            <button class="rounded-md bg-sky-500 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-600">Sajili Mshirika</button>
        </div>
    </form>
@endsection
