{{-- Expects $user, $roles (list<UserRole>), $selected ['diocese','jimbo','tawi'] --}}
@php
    $currentRole = old('role', $user->role?->value ?? ($roles[0]->value ?? ''));
@endphp
<div x-data="{ role: @js($currentRole) }" class="space-y-6">
    <x-card title="Taarifa za Mtumiaji">
        <div class="grid gap-4 md:grid-cols-2">
            <x-field name="name" label="Jina Kamili" :value="$user->name" required />
            <x-field name="title" label="Cheo / Title" :value="$user->title" hint="Mf. Askofu, Katibu Mkuu, Mchungaji, Mhasibu" />
            <x-field name="email" type="email" label="Barua pepe" :value="$user->email" required />
            <x-field name="phone" label="Simu" :value="$user->phone" />
            <div class="md:col-span-2">
                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true))> Akaunti iko hai
                </label>
            </div>
            <x-field name="password" type="password" label="Nenosiri {{ $user->exists ? '(acha wazi kutobadilisha)' : '' }}" :required="! $user->exists" autocomplete="new-password" />
            <x-field name="password_confirmation" type="password" label="Thibitisha Nenosiri" :required="! $user->exists" autocomplete="new-password" />
        </div>
    </x-card>

    <x-card title="Jukumu na Kitengo cha Usimamizi">
        <div class="space-y-4">
            <div>
                <label for="role" class="block text-sm font-medium text-slate-700">Jukumu <span class="text-red-600">*</span></label>
                <select id="role" name="role" x-model="role" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm md:w-1/2">
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}">{{ $role->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div x-show="['diocese_admin','jimbo_admin','tawi_admin'].includes(role)" x-cloak>
                <p class="mb-2 text-xs text-slate-500">
                    <span x-show="role === 'diocese_admin'">Chagua Dayosisi atakayoisimamia.</span>
                    <span x-show="role === 'jimbo_admin'">Chagua Dayosisi kisha Jimbo atakalolisimamia.</span>
                    <span x-show="role === 'tawi_admin'">Chagua Dayosisi, Jimbo kisha Tawi atakalolisimamia.</span>
                    Orodha inaonyesha vitengo vilivyo ndani ya mamlaka yako tu.
                </p>
                <x-org-selector level="tawi" :required="false" :diocese="$selected['diocese']" :jimbo="$selected['jimbo']" :tawi="$selected['tawi']" />
                @error('org_unit')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <p x-show="['super_admin','national_admin'].includes(role)" x-cloak class="text-xs text-slate-500">Majukumu ya Taifa yanahusu KMT Baraza Kuu yote.</p>
        </div>
    </x-card>
</div>
