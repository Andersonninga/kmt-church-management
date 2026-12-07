@php
    $currentLevel = old('level', $leader->level ?: array_key_first($allowedLevels));
@endphp
<div x-data="{ level: @js($currentLevel) }" class="space-y-6">
    <x-card title="Ngazi na Kitengo cha Uongozi">
        <div class="space-y-4">
            <div>
                <label for="level" class="block text-sm font-medium text-slate-700">Ngazi ya Uongozi <span class="text-red-600">*</span></label>
                <select id="level" name="level" x-model="level" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm md:w-1/2">
                    @foreach ($allowedLevels as $val => $label)
                        <option value="{{ $val }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <p x-show="level === 'national'" x-cloak class="rounded-md bg-sky-50 px-3 py-2 text-xs text-sky-900">
                Kiongozi huyu atasajiliwa chini ya <strong>KMT Baraza Kuu (Taifa)</strong>.
            </p>

            <div x-show="level !== 'national'" x-cloak>
                <p class="mb-2 text-xs text-slate-500">
                    <span x-show="level === 'diocese'">Chagua <strong>Dayosisi</strong> husika.</span>
                    <span x-show="level === 'jimbo'">Chagua <strong>Dayosisi</strong> kisha <strong>Jimbo</strong> husika.</span>
                    <span x-show="level === 'tawi'">Chagua <strong>Dayosisi</strong>, <strong>Jimbo</strong> kisha <strong>Tawi</strong> husika.</span>
                </p>
                <x-org-selector level="tawi" :required="false" :diocese="$selected['diocese']" :jimbo="$selected['jimbo']" :tawi="$selected['tawi']" />
                @error('org_unit')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>
    </x-card>

    <x-card title="Taarifa za Kiongozi">
        <div class="grid gap-4 md:grid-cols-2">
            <x-field name="full_name" label="Jina Kamili" :value="$leader->full_name" required />
            <x-field name="title" label="Cheo / Nafasi" :value="$leader->title" required hint="Mf. Askofu Mkuu, Katibu Mkuu, Mweka Hazina, Askofu, Mwenyekiti, Mchungaji Kiongozi" />
            <x-field name="department" label="Idara / Kamati (hiari)" :value="$leader->department" hint="Mf. Baraza Kuu, Kamati ya Fedha, Vijana, Wanawake" />
            <div>
                <label for="gender" class="block text-sm font-medium text-slate-700">Jinsia</label>
                <select id="gender" name="gender" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <option value="">— Chagua —</option>
                    <option value="male" @selected(old('gender', $leader->gender) === 'male')>Me (Male)</option>
                    <option value="female" @selected(old('gender', $leader->gender) === 'female')>Ke (Female)</option>
                </select>
            </div>
            <x-field name="phone" label="Simu" :value="$leader->phone" />
            <x-field name="email" type="email" label="Barua pepe" :value="$leader->email" />
            <x-field name="term_start" type="date" label="Tarehe ya Kuanza Uongozi" :value="$leader->term_start" />
            <x-field name="term_end" type="date" label="Tarehe ya Kumaliza Muda (hiari)" :value="$leader->term_end" />
            <div class="md:col-span-2">
                <x-field name="notes" type="textarea" label="Maelezo ya Ziada / Wasifu" :value="$leader->notes" />
            </div>
            <div class="flex items-center">
                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $leader->is_active ?? true))> Yupo kazini kwa sasa (Active)
                </label>
            </div>
        </div>
    </x-card>
</div>
