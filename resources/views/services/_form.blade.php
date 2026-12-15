@php
    $currentLevel = old('level', $service->level ?: array_key_first($allowedLevels));
    $initialOfferings = old('offerings', $offerings);
    $sundayServices = ['Ibada ya Jumapili', 'Ibada ya Kwanza', 'Ibada ya Pili', 'Ibada ya Shukrani', 'Ibada ya Muungano wa Jimbo'];
    $otherServices = ['Ibada ya Katikati ya Wiki', 'Ibada ya Maombi / Mkesha', 'Ibada ya Vijana', 'Ibada ya Kina Mama'];
    $allPresetServices = array_merge($sundayServices, $otherServices);
    $currentServiceName = old('service_name', $service->service_name ?: 'Ibada ya Jumapili');
    $initialChoice = in_array($currentServiceName, $allPresetServices, true) ? $currentServiceName : 'Ibada Nyingine';
    $initialPeople = array_values(old('people', $people ?? []));
    $existingPhotosList = $existingPhotos ?? collect();
@endphp

<datalist id="kmt-offering-types">
    @foreach (App\Models\ServiceOffering::COMMON_TYPES as $t)
        <option value="{{ $t }}">
    @endforeach
</datalist>

<div x-data="{
    level: @js($currentLevel),
    serviceChoice: @js($initialChoice),
    customServiceName: @js($initialChoice === 'Ibada Nyingine' ? $currentServiceName : ''),
    sundayServices: @js($sundayServices),
    hasTwoReadings() { return this.sundayServices.includes(this.serviceChoice); },
    resolvedServiceName() { return this.serviceChoice === 'Ibada Nyingine' ? this.customServiceName : this.serviceChoice; },
    adults: {{ (int) old('attendance_adults', $service->attendance_adults ?? 0) }},
    children: {{ (int) old('attendance_children', $service->attendance_children ?? 0) }},
    manualTotal: {{ (int) old('attendance_total', $service->attendance_total ?? 0) }},
    rows: @js(array_values($initialOfferings)),
    nextPersonKey: 1,
    peopleRows: @js($initialPeople).map((p, idx) => ({
        _k: idx + 1000,
        id: p.id || '',
        category: p.category || 'visitor',
        first_name: p.first_name || '',
        middle_name: p.middle_name || '',
        last_name: p.last_name || '',
        gender: p.gender || 'male',
        phone: p.phone || '',
        origin: p.origin || '',
        notes: p.notes || '',
    })),
    showVisitors: @js(collect($initialPeople)->contains('category', 'visitor')),
    showBaptized: @js(collect($initialPeople)->contains('category', 'baptized')),
    showWelcomed: @js(collect($initialPeople)->contains('category', 'welcomed')),
    existingPhotoCount: {{ $existingPhotosList->count() }},
    removedPhotoIds: @js(array_map('strval', old('remove_photos', []))),
    photoSlots: [{ _k: 1, error: '' }],
    nextPhotoKey: 2,
    remainingPhotos() { return Math.max(0, this.existingPhotoCount - this.removedPhotoIds.length); },
    canAddPhoto() { return (this.remainingPhotos() + this.photoSlots.length) < 3; },
    addPhotoSlot() { if (this.canAddPhoto()) this.photoSlots.push({ _k: this.nextPhotoKey++, error: '' }); },
    removePhotoSlot(idx) { this.photoSlots.splice(idx, 1); },
    checkPhotoSize(event, slot) {
        const file = event.target.files && event.target.files[0];
        if (!file) { slot.error = ''; return; }
        if (!file.type.startsWith('image/')) {
            slot.error = 'Tafadhali chagua faili la picha pekee.';
        } else if (file.size > 300 * 1024) {
            slot.error = 'Picha hii ina ' + Math.round(file.size / 1024) + 'KB — isizidi 300KB.';
        } else {
            slot.error = '';
        }
    },
    peopleByCat(cat) { return this.peopleRows.filter(p => p.category === cat); },
    addPerson(cat) {
        this.peopleRows.push({
            _k: this.nextPersonKey++,
            id: '',
            category: cat,
            first_name: '',
            middle_name: '',
            last_name: '',
            gender: 'male',
            phone: '',
            origin: '',
            notes: '',
        });
    },
    removePerson(person) {
        const idx = this.peopleRows.indexOf(person);
        if (idx !== -1) this.peopleRows.splice(idx, 1);
    },
    toggleCategory(cat, flagName) {
        if (this[flagName] && this.peopleByCat(cat).length === 0) {
            this.addPerson(cat);
        }
    },
    breakdownSum() { return (Number(this.adults)||0) + (Number(this.children)||0); },
    displayTotal() { return this.breakdownSum() > 0 ? this.breakdownSum() : (Number(this.manualTotal)||0); },
    offeringsTotal() { return this.rows.reduce((s, r) => s + (parseFloat(r.amount) || 0), 0); },
    addRow() { this.rows.push({ offering_type: '', amount: '', notes: '' }); },
    removeRow(i) { if (this.rows.length > 1) this.rows.splice(i, 1); }
}" class="space-y-6">

    <x-card title="Kitengo cha Ibada (Jimbo au Tawi)">
        <div class="space-y-4">
            <div>
                <label for="level" class="block text-sm font-medium text-slate-700">Ngazi ya Ibada <span class="text-red-600">*</span></label>
                <select id="level" name="level" x-model="level" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm md:w-1/2">
                    @foreach ($allowedLevels as $val => $label)
                        <option value="{{ $val }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <p class="mb-2 text-xs text-slate-500">
                    <span x-show="level === 'jimbo'">Chagua <strong>Dayosisi</strong> kisha <strong>Jimbo</strong> husika.</span>
                    <span x-show="level === 'tawi'">Chagua <strong>Dayosisi</strong>, <strong>Jimbo</strong> kisha <strong>Tawi</strong> husika.</span>
                </p>
                <x-org-selector level="tawi" :required="false" :diocese="$selected['diocese']" :jimbo="$selected['jimbo']" :tawi="$selected['tawi']" />
                @error('org_unit')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>
    </x-card>

    <x-card title="Taarifa za Ibada na Masomo">
        <div class="grid gap-4 md:grid-cols-2">
            <x-field name="service_date" type="date" label="Tarehe ya Ibada" :value="$service->service_date" required />

            <div>
                <label for="service_choice" class="block text-sm font-medium text-slate-700">Chagua Ibada <span class="text-red-600">*</span></label>
                <select id="service_choice" x-model="serviceChoice" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <optgroup label="Ibada Kuu / Jumapili (Somo la 1 na la 2)">
                        @foreach ($sundayServices as $sName)
                            <option value="{{ $sName }}">{{ $sName }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Ibada Zingine / Za Wiki (Somo la Biblia moja)">
                        @foreach ($otherServices as $sName)
                            <option value="{{ $sName }}">{{ $sName }}</option>
                        @endforeach
                        <option value="Ibada Nyingine">Ibada Nyingine (Andika jina)</option>
                    </optgroup>
                </select>
                <input type="hidden" name="service_name" :value="resolvedServiceName()">
                @error('service_name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div x-show="serviceChoice === 'Ibada Nyingine'" x-cloak class="md:col-span-2">
                <label class="block text-sm font-medium text-slate-700">Andika Jina la Ibada <span class="text-red-600">*</span></label>
                <input type="text" x-model="customServiceName" :required="serviceChoice === 'Ibada Nyingine'" placeholder="Mf. Ibada ya Ndoa, Ibada ya Mazishi, Ibada ya Nyumba kwa Nyumba"
                       class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            </div>

            {{-- Sunday / Main service: Somo la Kwanza & Somo la Pili --}}
            <div x-show="hasTwoReadings()" x-cloak>
                <x-field name="first_reading" label="Somo la Kwanza" :value="$service->first_reading" hint="Mf. Mwanzo 12:1-9" x-bind:disabled="!hasTwoReadings()" />
            </div>
            <div x-show="hasTwoReadings()" x-cloak>
                <x-field name="second_reading" label="Somo la Pili" :value="$service->second_reading" hint="Mf. Warumi 8:28-39" x-bind:disabled="!hasTwoReadings()" />
            </div>

            {{-- Weekday / Other service: Somo la Biblia --}}
            <div x-show="!hasTwoReadings()" x-cloak class="md:col-span-2">
                <x-field name="scripture_reading" label="Somo la Biblia" :value="$service->scripture_reading" hint="Mf. Zaburi 23:1-6" x-bind:disabled="hasTwoReadings()" />
            </div>

            <x-field name="sermon" label="Mahubiri (Neno / Kichwa cha Mahubiri)" :value="$service->sermon" hint="Mf. Yohana 3:16 — Upendo wa Mungu" />
            <x-field name="preacher" label="Mhubiri / Kiongozi wa Ibada" :value="$service->preacher" />
        </div>
    </x-card>

    <x-card title="Mahudhurio (Idadi ya Watu)">
        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label class="block text-sm font-medium text-slate-700">Jumla ya Watu Wazima</label>
                <input type="number" min="0" name="attendance_adults" x-model.number="adults" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Jumla ya Watoto</label>
                <input type="number" min="0" name="attendance_children" x-model.number="children" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Jumla Kuu ya Watu</label>
                <input type="number" min="0" name="attendance_total" :value="displayTotal()" @input="manualTotal = $event.target.value" :readonly="breakdownSum() > 0"
                       class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm font-bold text-sky-700 read-only:bg-sky-50">
                <p class="mt-1 text-[11px] text-slate-500">Watu Wazima + Watoto inajijumlisha moja kwa moja.</p>
            </div>
        </div>
    </x-card>

    <x-card title="Aina Zote za Sadaka za Siku Hiyo">
        <x-slot:actions>
            <button type="button" @click="addRow()" class="rounded-md bg-sky-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-sky-600">+ Ongeza Aina ya Sadaka</button>
        </x-slot:actions>

        <div class="space-y-3">
            <template x-for="(row, index) in rows" :key="index">
                <div class="grid gap-3 rounded-md bg-slate-50 p-3 md:grid-cols-12 items-end">
                    <div class="md:col-span-5">
                        <label class="block text-xs font-medium text-slate-600">Aina ya Sadaka</label>
                        <input :name="'offerings[' + index + '][offering_type]'" x-model="row.offering_type" list="kmt-offering-types"
                               placeholder="Mf. Sadaka ya Kawaida, Zaka, Shukrani…" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-xs font-medium text-slate-600">Kiasi (TZS)</label>
                        <input :name="'offerings[' + index + '][amount]'" x-model="row.amount" type="number" step="0.01" min="0"
                               placeholder="0.00" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-xs font-medium text-slate-600">Maelezo (hiari)</label>
                        <input :name="'offerings[' + index + '][notes]'" x-model="row.notes" placeholder="Maelezo"
                               class="mt-1 w-full rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                    </div>
                    <div class="md:col-span-1 text-right">
                        <button type="button" @click="removeRow(index)" x-show="rows.length > 1"
                                class="rounded border border-red-300 px-2.5 py-1.5 text-xs text-red-600 hover:bg-red-50">✕</button>
                    </div>
                </div>
            </template>
        </div>

        <div class="mt-4 flex justify-end border-t border-slate-100 pt-3 text-sm">
            <span>Jumla ya Sadaka Zote: <strong class="text-lg text-sky-700" x-text="'TZS ' + offeringsTotal().toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></strong></span>
        </div>
    </x-card>

    <x-card title="Matangazo ya Siku Hiyo">
        <div class="space-y-4">
            <x-field name="announcements" type="textarea" rows="4" label="Matangazo ya Siku (Announcements)" :value="$service->announcements" hint="Andika matangazo yote yaliyotolewa kwenye ibada hii." />
            <x-field name="notes" type="textarea" rows="2" label="Maelezo ya Ziada (hiari)" :value="$service->notes" />
        </div>
    </x-card>

    <x-card title="Wageni, Waliobatizwa na Waliokaribishwa (hiari)">
        <p class="mb-3 text-xs text-slate-500">
            Chagua kama kulikuwa na wageni, waliobatizwa au waliokaribishwa siku hii. Watakaorekodiwa hapa wataongezwa pia moja kwa moja kwenye orodha ya <strong>Washirika</strong>.
        </p>
        <div class="flex flex-wrap gap-4 border-b border-slate-100 pb-3 text-sm">
            <label class="flex items-center gap-2 font-medium text-slate-700 cursor-pointer">
                <input type="checkbox" x-model="showVisitors" @change="toggleCategory('visitor', 'showVisitors')"> Wageni
            </label>
            <label class="flex items-center gap-2 font-medium text-slate-700 cursor-pointer">
                <input type="checkbox" x-model="showBaptized" @change="toggleCategory('baptized', 'showBaptized')"> Waliobatizwa
            </label>
            <label class="flex items-center gap-2 font-medium text-slate-700 cursor-pointer">
                <input type="checkbox" x-model="showWelcomed" @change="toggleCategory('welcomed', 'showWelcomed')"> Waliokaribishwa
            </label>
        </div>

        @foreach ([
            ['cat' => 'visitor', 'flag' => 'showVisitors', 'title' => 'Wageni (Visitors)', 'originLabel' => 'Ametokea Wapi / Kanisa', 'originPlaceholder' => 'Mf. KMT Dodoma / Mgeni'],
            ['cat' => 'baptized', 'flag' => 'showBaptized', 'title' => 'Waliobatizwa (Baptized)', 'originLabel' => 'Maelezo / Mahali', 'originPlaceholder' => 'Mf. Darasa la Ubatizo'],
            ['cat' => 'welcomed', 'flag' => 'showWelcomed', 'title' => 'Waliokaribishwa (Welcomed)', 'originLabel' => 'Kutoka Kanisa / Jimbo Gani', 'originPlaceholder' => 'Mf. KMT Mwanza / Kanisa lingine'],
        ] as $section)
            <div x-show="{{ $section['flag'] }}" x-cloak class="mt-4 space-y-2 rounded-lg border border-slate-200 bg-slate-50/70 p-3">
                <div class="flex items-center justify-between gap-2">
                    <h4 class="text-xs font-semibold uppercase tracking-wide text-sky-700">{{ $section['title'] }}</h4>
                    <button type="button" @click="addPerson('{{ $section['cat'] }}')" class="rounded bg-sky-500 px-2.5 py-1 text-xs font-semibold text-white hover:bg-sky-600">
                        + Ongeza
                    </button>
                </div>
                <template x-for="person in peopleByCat('{{ $section['cat'] }}')" :key="person._k">
                    <div class="grid gap-2 rounded border border-slate-200 bg-white p-2.5 md:grid-cols-12 items-end">
                        <input type="hidden" :name="'people[' + peopleRows.indexOf(person) + '][id]'" :value="person.id">
                        <input type="hidden" :name="'people[' + peopleRows.indexOf(person) + '][category]'" value="{{ $section['cat'] }}">
                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-medium text-slate-600">Jina la Kwanza *</label>
                            <input type="text" :name="'people[' + peopleRows.indexOf(person) + '][first_name]'" x-model="person.first_name"
                                   :required="{{ $section['flag'] }}" class="mt-0.5 w-full rounded border border-slate-300 px-2 py-1 text-sm">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-medium text-slate-600">Jina la Kati</label>
                            <input type="text" :name="'people[' + peopleRows.indexOf(person) + '][middle_name]'" x-model="person.middle_name"
                                   class="mt-0.5 w-full rounded border border-slate-300 px-2 py-1 text-sm">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-medium text-slate-600">Jina la Ukoo *</label>
                            <input type="text" :name="'people[' + peopleRows.indexOf(person) + '][last_name]'" x-model="person.last_name"
                                   :required="{{ $section['flag'] }}" class="mt-0.5 w-full rounded border border-slate-300 px-2 py-1 text-sm">
                        </div>
                        <div class="md:col-span-1">
                            <label class="block text-[11px] font-medium text-slate-600">Jinsia</label>
                            <select :name="'people[' + peopleRows.indexOf(person) + '][gender]'" x-model="person.gender"
                                    class="mt-0.5 w-full rounded border border-slate-300 px-1.5 py-1 text-sm">
                                <option value="male">Me</option>
                                <option value="female">Ke</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-medium text-slate-600">Simu</label>
                            <input type="text" :name="'people[' + peopleRows.indexOf(person) + '][phone]'" x-model="person.phone"
                                   class="mt-0.5 w-full rounded border border-slate-300 px-2 py-1 text-sm">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-medium text-slate-600">{{ $section['originLabel'] }}</label>
                            <input type="text" :name="'people[' + peopleRows.indexOf(person) + '][origin]'" x-model="person.origin"
                                   placeholder="{{ $section['originPlaceholder'] }}" class="mt-0.5 w-full rounded border border-slate-300 px-2 py-1 text-sm">
                        </div>
                        <div class="md:col-span-1 text-right">
                            <button type="button" @click="removePerson(person)"
                                    class="rounded border border-red-300 px-2 py-1 text-xs text-red-600 hover:bg-red-50">✕</button>
                        </div>
                    </div>
                </template>
            </div>
        @endforeach
    </x-card>

    <x-card title="Picha za Matukio ya Ibada (Zisizidi 3 · Kila moja isizidi 300KB)">
        <x-slot:actions>
            <button type="button" @click="addPhotoSlot()" x-show="canAddPhoto()"
                    class="rounded-md bg-sky-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-sky-600">+ Ongeza Picha</button>
        </x-slot:actions>

        <p class="mb-3 text-xs text-slate-500">
            Pakia picha chache za matukio ya ibada (aina yoyote ya picha kama JPG, PNG, WEBP, GIF; ukubwa usizidi <strong>300KB</strong> kwa picha) pamoja na maelezo (caption).
        </p>

        @if ($existingPhotosList->isNotEmpty())
            <div class="mb-4 grid gap-3 sm:grid-cols-3">
                @foreach ($existingPhotosList as $ep)
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5 text-xs">
                        <img src="{{ route('services.photos.view', [$service, $ep]) }}" alt="{{ $ep->caption ?: $ep->original_name }}"
                             class="mb-2 h-28 w-full rounded object-cover">
                        <input type="text" name="existing_captions[{{ $ep->id }}]" value="{{ old('existing_captions.'.$ep->id, $ep->caption) }}"
                               placeholder="Maelezo (Caption)" class="mb-2 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                        <label class="flex items-center gap-1.5 text-rose-700 cursor-pointer">
                            <input type="checkbox" name="remove_photos[]" value="{{ $ep->id }}" x-model="removedPhotoIds"> Ondoa picha hii ({{ $ep->humanSize() }})
                        </label>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="space-y-2" x-show="remainingPhotos() < 3">
            <template x-for="(slot, sIdx) in photoSlots" :key="slot._k">
                <div class="grid gap-3 rounded-md bg-slate-50 p-3 md:grid-cols-12 items-start">
                    <div class="md:col-span-5">
                        <label class="block text-xs font-medium text-slate-600">Chagua Picha (≤ 300KB)</label>
                        <input type="file" name="photos[]" accept="image/*" @change="checkPhotoSize($event, slot)"
                               class="mt-1 block w-full text-xs">
                        <p x-show="slot.error" x-text="slot.error" class="mt-1 text-xs font-medium text-red-600"></p>
                    </div>
                    <div class="md:col-span-6">
                        <label class="block text-xs font-medium text-slate-600">Maelezo / Caption ya Picha</label>
                        <input type="text" name="photo_captions[]" placeholder="Mf. Ubatizo wa washirika wapya / Kwaya ikihudumu"
                               class="mt-1 w-full rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                    </div>
                    <div class="md:col-span-1 pt-5 text-right">
                        <button type="button" @click="removePhotoSlot(sIdx)" x-show="photoSlots.length > 1"
                                class="rounded border border-red-300 px-2 py-1 text-xs text-red-600 hover:bg-red-50">✕</button>
                    </div>
                </div>
            </template>
        </div>

        @error('photos')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
        @error('photos.*')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
    </x-card>
</div>
