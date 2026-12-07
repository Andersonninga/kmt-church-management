@php
    $currentLevel = old('level', $department->level ?: array_key_first($allowedLevels));
@endphp
<datalist id="kmt-dept-names">
    @foreach (App\Models\OrganizationalDepartment::COMMON_NAMES as $n)
        <option value="{{ $n }}">
    @endforeach
</datalist>

<div x-data="{ level: @js($currentLevel) }" class="space-y-6">
    <x-card title="Ngazi na Kitengo cha Idara">
        <div class="space-y-4">
            <div>
                <label for="level" class="block text-sm font-medium text-slate-700">Ngazi (Sector) <span class="text-red-600">*</span></label>
                <select id="level" name="level" x-model="level" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm md:w-1/2">
                    @foreach ($allowedLevels as $val => $label)
                        <option value="{{ $val }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <p x-show="level === 'national'" x-cloak class="rounded-md bg-sky-50 px-3 py-2 text-xs text-sky-900">
                Idara hii itasajiliwa chini ya <strong>KMT Baraza Kuu (Taifa)</strong>.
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

    <x-card title="Taarifa za Idara">
        <div class="grid gap-4 md:grid-cols-2">
            <x-field name="name" label="Jina la Idara" :value="$department->name" list="kmt-dept-names" required hint="Mf. Idara ya Vijana, Idara ya Kina Mama, Idara ya Kwaya" />
            <x-field name="code" label="Msimbo / Kifupisho (hiari)" :value="$department->code" hint="Mf. VIJ-01" />
            <x-field name="leader_name" label="Mkuu / Kiongozi wa Idara" :value="$department->leader_name" />
            <x-field name="leader_phone" label="Simu ya Kiongozi" :value="$department->leader_phone" />
            <x-field name="leader_email" type="email" label="Barua pepe ya Kiongozi" :value="$department->leader_email" />
            <div class="flex items-end">
                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $department->is_active ?? true))> Idara iko hai (Active)
                </label>
            </div>
            <div class="md:col-span-2">
                <x-field name="description" type="textarea" label="Maelezo / Majukumu ya Idara" :value="$department->description" />
            </div>
        </div>
    </x-card>
</div>
