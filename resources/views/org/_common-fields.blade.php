{{--
    Common registration fields for Dayosisi / Jimbo / Tawi.
    Expects: $unit (model), $leaderLabel (e.g. "Askofu"), $withDocument (bool)
--}}
@php $withDocument = $withDocument ?? false; @endphp

<datalist id="kmt-regions">
    @foreach (config('kmt.regions') as $region)
        <option value="{{ $region }}">
    @endforeach
</datalist>

<x-card title="Mahali na Mawasiliano / Location & Contacts">
    <div class="grid gap-4 md:grid-cols-2">
        <x-field name="region" label="Mkoa (Region)" :value="$unit->region" list="kmt-regions" required />
        <x-field name="district" label="Wilaya (District)" :value="$unit->district" required />
        <x-field name="location" label="Eneo la Kijiografia (Geographical location)" :value="$unit->location" hint="Mf. Kata / Mtaa / Kijiji" />
        <x-field name="postal_address" label="Sanduku la Posta" :value="$unit->postal_address" hint="Mf. S.L.P 123, Musoma" />
        <div class="md:col-span-2">
            <x-field name="physical_address" type="textarea" label="Anwani ya Mahali (Physical address)" :value="$unit->physical_address" />
        </div>
        <x-field name="phone" label="Simu" :value="$unit->phone" />
        <x-field name="email" type="email" label="Barua pepe" :value="$unit->email" />
        <x-field name="latitude" type="number" step="0.0000001" label="Latitude (hiari)" :value="$unit->latitude" />
        <x-field name="longitude" type="number" step="0.0000001" label="Longitude (hiari)" :value="$unit->longitude" />
    </div>
</x-card>

<x-card title="{{ $leaderLabel }}">
    <div class="grid gap-4 md:grid-cols-2">
        <x-field name="leader_name" label="Jina la {{ $leaderLabel }}" :value="$unit->leader_name" />
        <x-field name="leader_title" label="Cheo" :value="$unit->leader_title" hint="Mf. Askofu, Mchungaji Kiongozi, Mchungaji" />
        <x-field name="leader_phone" label="Simu ya {{ $leaderLabel }}" :value="$unit->leader_phone" />
        <x-field name="leader_email" type="email" label="Barua pepe ya {{ $leaderLabel }}" :value="$unit->leader_email" />
    </div>
</x-card>

@if ($withDocument)
    <x-card title="Hati Rasmi ya Usajili (hiari) / Official registration document">
        <div class="grid gap-4 md:grid-cols-3">
            <div>
                <label class="block text-sm font-medium text-slate-700" for="document_type">Aina ya Hati</label>
                <select id="document_type" name="document_type" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @foreach (config('kmt.document_types') as $key => $label)
                        <option value="{{ $key }}" @selected(old('document_type', 'registration_certificate') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <x-field name="document_title" label="Kichwa cha Hati" />
            <div>
                <label class="block text-sm font-medium text-slate-700" for="registration_document">Faili</label>
                <input id="registration_document" name="registration_document" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="mt-1 block w-full text-sm">
                <p class="mt-1 text-xs text-slate-500">PDF, picha au Word, hadi MB {{ (int) (config('kmt.document_max_kb') / 1024) }}. Hati zaidi zinaweza kupakiwa baadaye.</p>
            </div>
        </div>
    </x-card>

    <x-card title="Akaunti ya Kuingia ya Kitengo Hiki (hiari) / Unit Login Account">
        <p class="mb-3 text-xs text-slate-500">
            Ukitaka msimamizi wa kitengo hiki aweze kuingia mara moja na kuona taarifa za kitengo chake tu, jaza taarifa hizi. Unaweza pia kuongeza akaunti baadaye.
        </p>
        <div class="grid gap-4 md:grid-cols-2">
            <x-field name="admin_name" label="Jina la Msimamizi (wa Kuingia)" />
            <x-field name="admin_title" label="Cheo cha Msimamizi (hiari)" hint="Mf. Askofu, Mchungaji, Katibu, Mhasibu" />
            <x-field name="admin_email" type="email" label="Barua pepe ya Kuingia" autocomplete="off" />
            <x-field name="admin_password" type="password" label="Nenosiri (angalau herufi na namba 8)" autocomplete="new-password" />
            <x-field name="admin_password_confirmation" type="password" label="Thibitisha Nenosiri" autocomplete="new-password" />
        </div>
    </x-card>
@endif
