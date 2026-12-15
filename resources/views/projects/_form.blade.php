@php
    $currentLevel = old('level', $project->level ?: array_key_first($allowedLevels));
@endphp
<datalist id="kmt-project-categories">
    @foreach (App\Models\OrganizationalProject::CATEGORIES as $cat)
        <option value="{{ $cat }}">
    @endforeach
</datalist>

<div x-data="{
    level: @js($currentLevel),
    departmentId: @js((string) old('department_id', $project->department_id ?? '')),
    departments: @js($departments->map(fn ($d) => ['id' => (string) $d->id, 'name' => $d->name, 'level' => $d->level])->values()),
    filteredDepartments() { return this.departments.filter(d => d.level === this.level); },
    onLevelChange() {
        if (!this.filteredDepartments().some(d => d.id === String(this.departmentId))) {
            this.departmentId = '';
        }
    }
}" class="space-y-6">
    <x-card title="Ngazi na Kitengo cha Mradi">
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label for="level" class="block text-sm font-medium text-slate-700">Ngazi (Sector) <span class="text-red-600">*</span></label>
                <select id="level" name="level" x-model="level" @change="onLevelChange()" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($allowedLevels as $val => $label)
                        <option value="{{ $val }}">{{ $label }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Kila ngazi inasimamia miradi yake yenyewe.</p>
            </div>
            <div>
                <label for="department_id" class="block text-sm font-medium text-slate-700">Idara Husika (hiari)</label>
                <select id="department_id" name="department_id" x-model="departmentId" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <option value="">— Hakuna / Mradi wa Jumla —</option>
                    <template x-for="dept in filteredDepartments()" :key="dept.id">
                        <option :value="dept.id" :selected="dept.id === String(departmentId)" x-text="dept.name"></option>
                    </template>
                </select>
                @error('department_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>
        <input type="hidden" name="diocese_id" value="{{ $selected['diocese'] }}">
        <input type="hidden" name="jimbo_id" value="{{ $selected['jimbo'] }}">
        <input type="hidden" name="tawi_id" value="{{ $selected['tawi'] }}">
    </x-card>

    <x-card title="Taarifa za Mradi">
        <div class="grid gap-4 md:grid-cols-2">
            <x-field name="name" label="Jina la Mradi" :value="$project->name" required />
            <x-field name="category" label="Aina / Sekta ya Mradi" :value="$project->category" list="kmt-project-categories" hint="Mf. Kilimo, Ujenzi, Elimu, Afya, Biashara" />
            <x-field name="code" label="Namba ya Mradi (hiari)" :value="$project->code" />
            <div>
                <label for="status" class="block text-sm font-medium text-slate-700">Hali ya Mradi <span class="text-red-600">*</span></label>
                <select id="status" name="status" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @foreach (App\Models\OrganizationalProject::STATUSES as $val => $label)
                        <option value="{{ $val }}" @selected(old('status', $project->status ?: 'active') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <x-field name="budget" type="number" step="0.01" min="0" label="Bajeti (TZS)" :value="$project->budget" />
            <x-field name="manager_name" label="Msimamizi wa Mradi" :value="$project->manager_name" />
            <x-field name="manager_phone" label="Simu ya Msimamizi" :value="$project->manager_phone" />
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-field name="start_date" type="date" label="Tarehe ya Kuanza" :value="$project->start_date" />
                <x-field name="end_date" type="date" label="Tarehe ya Kukamilika" :value="$project->end_date" />
            </div>
            <div class="md:col-span-2">
                <x-field name="description" type="textarea" label="Maelezo ya Mradi" :value="$project->description" />
            </div>
        </div>
    </x-card>
</div>
