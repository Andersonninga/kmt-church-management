@extends('layouts.app')

@section('title', auth()->user()->isNational() ? __('Dashibodi ya Usimamizi wa Muundo wa Taifa') : __('Muundo wa Kanisa'))

@section('content')
    {{-- Statistics --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat :label="__('Dayosisi Zilizosajiliwa')" :value="number_format($stats['dioceses_total'])" :hint="number_format($stats['dioceses_active']).' hai · '.number_format($stats['dioceses_inactive']).' zimezimwa'" />
        <x-stat :label="__('Majimbo Yaliyosajiliwa')" color="sky" :value="number_format($stats['majimbo_total'])" :hint="number_format($stats['majimbo_active']).' hai · '.number_format($stats['majimbo_inactive']).' yamezimwa'" />
        <x-stat :label="__('Matawi Yaliyosajiliwa')" color="violet" :value="number_format($stats['tawis_total'])" :hint="number_format($stats['tawis_active']).' hai · '.number_format($stats['tawis_inactive']).' yamezimwa'" />
        <x-stat :label="__('Washirika')" color="slate" :value="number_format($stats['members_total'])" />
    </div>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat :label="__('Dayosisi Hai')" :value="number_format($stats['dioceses_active'])" />
        <x-stat :label="__('Majimbo Hai')" color="sky" :value="number_format($stats['majimbo_active'])" />
        <x-stat :label="__('Matawi Hai')" color="violet" :value="number_format($stats['tawis_active'])" />
        <x-stat :label="__('Vitengo Visivyotumika')" color="red" :value="number_format($stats['inactive_total'])" :hint="__('Dayosisi + Majimbo + Matawi yaliyozimwa')" />
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        {{-- Organizational tree --}}
        <x-card :title="__('Mti wa Muundo wa Kanisa (KMT → Dayosisi → Jimbo → Tawi)')" class="xl:col-span-2">
            <x-slot:actions>
                @can('create', App\Models\Diocese::class)
                    <a href="{{ route('dioceses.create') }}" class="rounded-md bg-sky-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-sky-600">{{ __('+ Sajili Dayosisi') }}</a>
                @endcan
            </x-slot:actions>

            <div x-data="orgTree(@js($tree))" x-cloak>
                <div class="mb-4 flex flex-wrap items-center gap-2">
                    <input type="search" x-model.debounce.200ms="q" placeholder="Tafuta kwa jina, namba, mkoa, wilaya au kiongozi…"
                           class="min-w-[16rem] flex-1 rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                    <button type="button" @click="expandAll()" class="rounded-md border border-slate-300 px-3 py-2 text-xs hover:bg-slate-50">{{ __('Fungua Zote') }}</button>
                    <button type="button" @click="collapseAll()" class="rounded-md border border-slate-300 px-3 py-2 text-xs hover:bg-slate-50">{{ __('Funga Zote') }}</button>
                    <span x-show="searching()" class="text-xs text-slate-500" x-text="matchCount() + ' vimepatikana'"></span>
                </div>

                <div class="font-mono text-sm">
                    <div class="flex items-center gap-2 font-semibold text-sky-900">
                        <span>🏛️</span> KMT Baraza Kuu
                        <span class="text-xs font-normal text-slate-500" x-text="'(' + tree.length + ' Dayosisi)'"></span>
                    </div>

                    <template x-if="tree.length === 0">
                        <p class="ml-6 mt-2 font-sans text-sm text-slate-500">Bado hakuna Dayosisi iliyosajiliwa.</p>
                    </template>

                    <ul class="ml-3 border-l border-slate-300 pl-4">
                        <template x-for="d in tree" :key="'d' + d.id">
                            <li x-show="showDiocese(d)" class="mt-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button" @click="toggle('d' + d.id)" class="w-5 text-slate-500"
                                            x-text="d.children.length ? (isOpen('d' + d.id) ? '▾' : '▸') : '•'"></button>
                                    <span class="rounded bg-sky-100 px-1.5 text-[10px] font-sans font-semibold text-sky-700">DAYOSISI</span>
                                    <template x-if="d.url"><a :href="d.url" class="font-semibold text-sky-700 hover:underline" x-text="d.name"></a></template>
                                    <template x-if="!d.url"><span class="font-semibold" x-text="d.name"></span></template>
                                    <span class="text-xs text-slate-400" x-text="d.code"></span>
                                    <span x-show="!d.active" class="rounded bg-red-100 px-1.5 text-[10px] font-sans text-red-700">IMEZIMWA</span>
                                    <span class="font-sans text-xs text-slate-500" x-text="d.children.length + ' Majimbo · ' + countTawis(d) + ' Matawi'"></span>
                                </div>

                                <ul x-show="isOpen('d' + d.id)" class="ml-3 border-l border-slate-200 pl-4">
                                    <template x-for="j in d.children" :key="'j' + j.id">
                                        <li x-show="showJimbo(j, d)" class="mt-1.5">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <button type="button" @click="toggle('j' + j.id)" class="w-5 text-slate-500"
                                                        x-text="j.children.length ? (isOpen('j' + j.id) ? '▾' : '▸') : '•'"></button>
                                                <span class="rounded bg-sky-100 px-1.5 text-[10px] font-sans font-semibold text-sky-800">JIMBO</span>
                                                <template x-if="j.url"><a :href="j.url" class="text-sky-800 hover:underline" x-text="j.name"></a></template>
                                                <template x-if="!j.url"><span x-text="j.name"></span></template>
                                                <span class="text-xs text-slate-400" x-text="j.code"></span>
                                                <span x-show="!j.active" class="rounded bg-red-100 px-1.5 text-[10px] font-sans text-red-700">IMEZIMWA</span>
                                                <span class="font-sans text-xs text-slate-500" x-text="j.children.length + ' Matawi'"></span>
                                            </div>

                                            <ul x-show="isOpen('j' + j.id)" class="ml-3 border-l border-slate-200 pl-4">
                                                <template x-for="t in j.children" :key="'t' + t.id">
                                                    <li x-show="showTawi(t, j, d)" class="mt-1 flex flex-wrap items-center gap-2">
                                                        <span class="w-5 text-slate-400">└</span>
                                                        <span class="rounded bg-violet-100 px-1.5 text-[10px] font-sans font-semibold text-violet-800">TAWI</span>
                                                        <a :href="t.url" class="text-violet-800 hover:underline" x-text="t.name"></a>
                                                        <span class="text-xs text-slate-400" x-text="t.code"></span>
                                                        <span x-show="!t.active" class="rounded bg-red-100 px-1.5 text-[10px] font-sans text-red-700">IMEZIMWA</span>
                                                        <span class="font-sans text-xs text-slate-400" x-text="t.leader ? '· ' + t.leader : ''"></span>
                                                    </li>
                                                </template>
                                            </ul>
                                        </li>
                                    </template>
                                </ul>
                            </li>
                        </template>
                    </ul>
                </div>
            </div>
        </x-card>

        {{-- Recently registered & National Leaders --}}
        <div class="space-y-6">
            @if (auth()->user()->isNational())
                <x-card title="Viongozi wa KMT Baraza Kuu">
                    <x-slot:actions>
                        <a href="{{ route('leaders.index', ['level' => 'national']) }}" class="text-xs text-sky-600 hover:underline">Wote →</a>
                        <a href="{{ route('leaders.create', ['level' => 'national']) }}" class="rounded-md bg-sky-500 px-2.5 py-1 text-xs font-semibold text-white hover:bg-sky-600">+ Ongeza</a>
                    </x-slot:actions>
                    <ul class="divide-y divide-slate-100 text-sm">
                        @forelse ($nationalLeaders as $nl)
                            <li class="py-2">
                                <a href="{{ route('leaders.show', $nl) }}" class="font-medium text-sky-700 hover:underline">{{ $nl->full_name }}</a>
                                <div class="text-xs text-slate-500">{{ $nl->title }}{{ $nl->department ? ' · '.$nl->department : '' }}{{ $nl->phone ? ' · '.$nl->phone : '' }}</div>
                            </li>
                        @empty
                            <li class="py-2 text-slate-500">Bado hakuna viongozi wa KMT Baraza Kuu waliosajiliwa.</li>
                        @endforelse
                    </ul>
                </x-card>

                <x-card title="Idara za KMT Baraza Kuu">
                    <x-slot:actions>
                        <a href="{{ route('departments.index', ['level' => 'national']) }}" class="text-xs text-sky-600 hover:underline">Zote →</a>
                        <a href="{{ route('departments.create', ['level' => 'national']) }}" class="rounded-md bg-sky-500 px-2.5 py-1 text-xs font-semibold text-white hover:bg-sky-600">+ Ongeza</a>
                    </x-slot:actions>
                    <ul class="divide-y divide-slate-100 text-sm">
                        @forelse ($nationalDepartments as $nd)
                            <li class="py-2">
                                <a href="{{ route('departments.show', $nd) }}" class="font-medium text-sky-700 hover:underline">{{ $nd->name }}</a>
                                <div class="text-xs text-slate-500">{{ $nd->leader_name ?: 'Hakuna kiongozi' }}</div>
                            </li>
                        @empty
                            <li class="py-2 text-slate-500">Bado hakuna idara za KMT Baraza Kuu zilizosajiliwa.</li>
                        @endforelse
                    </ul>
                </x-card>

                <x-card title="Miradi Yote (KMT, Dayosisi, Jimbo, Tawi)">
                    <div class="flex items-center justify-between">
                        <div class="text-sm text-slate-600">Jumla ya miradi iliyosajiliwa: <strong class="text-slate-900">{{ $allProjectsCount }}</strong></div>
                        <a href="{{ route('projects.index') }}" class="rounded-md bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-900">Angalia Miradi Yote →</a>
                    </div>
                </x-card>
            @endif

            <x-card title="Vitengo Vilivyosajiliwa Karibuni">
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($recent as $row)
                        <li class="py-2">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <span class="text-[10px] font-semibold uppercase text-slate-500">{{ $row['level'] }}</span>
                                    @if ($row['url'])
                                        <a href="{{ $row['url'] }}" class="block font-medium text-sky-700 hover:underline">{{ $row['name'] }}</a>
                                    @else
                                        <span class="block font-medium">{{ $row['name'] }}</span>
                                    @endif
                                    <span class="text-xs text-slate-500">{{ $row['code'] }} · chini ya {{ $row['parent'] ?? '—' }}</span>
                                </div>
                                <div class="text-right text-xs text-slate-500">
                                    <x-status-badge :active="$row['active']" />
                                    <div class="mt-1">{{ $row['created_at']?->format('d/m/Y') }}</div>
                                </div>
                            </div>
                        </li>
                    @empty
                        <li class="py-2 text-slate-500">Hakuna usajili bado.</li>
                    @endforelse
                </ul>
            </x-card>
        </div>
    </div>

    @if ($breakdown->isNotEmpty())
        <x-card title="Takwimu kwa Kila Dayosisi (Ripoti)">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-3 py-2">Dayosisi</th>
                        <th class="px-3 py-2">Mkoa</th>
                        <th class="px-3 py-2 text-right">Majimbo (hai/jumla)</th>
                        <th class="px-3 py-2 text-right">Matawi (hai/jumla)</th>
                        <th class="px-3 py-2">Hali</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($breakdown as $d)
                        <tr>
                            <td class="px-3 py-2"><a href="{{ route('dioceses.show', $d) }}" class="font-medium text-sky-700 hover:underline">{{ $d->name }}</a> <span class="text-xs text-slate-400">{{ $d->code }}</span></td>
                            <td class="px-3 py-2">{{ $d->region }}</td>
                            <td class="px-3 py-2 text-right">{{ $d->active_majimbo_count }} / {{ $d->majimbo_count }}</td>
                            <td class="px-3 py-2 text-right">{{ $d->active_tawis_count }} / {{ $d->tawis_count }}</td>
                            <td class="px-3 py-2"><x-status-badge :active="$d->is_active" /></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    @endif
@endsection
