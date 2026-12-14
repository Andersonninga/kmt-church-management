@extends('layouts.app')

@section('title', 'Maombi ya Akaunti / Pending Approvals')

@section('content')
    <x-card title="Maombi yanayosubiri ({{ $pending->total() }})">
        <x-slot:actions>
            <a href="{{ route('users.index') }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Watumiaji wote</a>
        </x-slot:actions>

        <p class="mb-4 text-sm text-slate-600">
            Watu hawa wamejithibitisha kwa Google na wameomba kusimamia vitengo vilivyoonyeshwa.
            <span class="font-medium text-slate-800">Hawawezi kuingia kwenye mfumo mpaka uidhinishe.</span>
            Hakikisha unamfahamu mtu na kwamba kweli anahusika na kitengo hicho kabla ya kuidhinisha.
        </p>

        <div class="space-y-3">
            @forelse ($pending as $applicant)
                <div class="rounded-lg border border-amber-200 bg-amber-50/60 p-4"
                     x-data="{ rejecting: false }">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-800 break-words">{{ $applicant->name }}</div>
                            <div class="text-sm text-slate-600 break-all">{{ $applicant->email }}</div>
                            @if ($applicant->phone)
                                <div class="text-sm text-slate-600">{{ $applicant->phone }}</div>
                            @endif
                        </div>
                        <x-approval-badge :status="$applicant->approval_status" class="shrink-0" />
                    </div>

                    <dl class="mt-3 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2">
                        @if ($applicant->title)
                            <div class="flex gap-2">
                                <dt class="shrink-0 text-slate-500">Cheo:</dt>
                                <dd class="font-medium text-slate-800">{{ $applicant->title }}</dd>
                            </div>
                        @endif
                        <div class="flex gap-2">
                            <dt class="shrink-0 text-slate-500">Jukumu:</dt>
                            <dd class="font-medium text-slate-800">{{ $applicant->role->label() }}</dd>
                        </div>
                        <div class="flex gap-2">
                            <dt class="shrink-0 text-slate-500">Kitengo:</dt>
                            <dd class="font-medium text-slate-800 break-words">{{ $applicant->assignmentLabel() }}</dd>
                        </div>
                        <div class="flex gap-2">
                            <dt class="shrink-0 text-slate-500">Aliomba:</dt>
                            <dd class="text-slate-700">{{ $applicant->created_at?->format('d/m/Y H:i') }}</dd>
                        </div>
                    </dl>

                    @can('approve', $applicant)
                        <div class="mt-4 flex flex-wrap gap-2" x-show="! rejecting">
                            <form method="POST" action="{{ route('users.approve', $applicant) }}">
                                @csrf
                                <button class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                                    Idhinisha
                                </button>
                            </form>
                            <button type="button" @click="rejecting = true"
                                    class="rounded-md border border-rose-300 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">
                                Kataa
                            </button>
                        </div>

                        <form method="POST" action="{{ route('users.reject', $applicant) }}"
                              class="mt-4 space-y-2" x-show="rejecting" x-cloak>
                            @csrf
                            <label class="block text-sm font-medium text-slate-700" for="note-{{ $applicant->id }}">
                                Sababu (hiari — atatumiwa kwa barua pepe)
                            </label>
                            <textarea id="note-{{ $applicant->id }}" name="approval_note" rows="2" maxlength="500"
                                      class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                                      placeholder="Mfano: Tafadhali wasiliana na ofisi ya Dayosisi kwanza."></textarea>
                            <div class="flex flex-wrap gap-2">
                                <button class="rounded-md bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">
                                    Thibitisha kukataa
                                </button>
                                <button type="button" @click="rejecting = false"
                                        class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">
                                    Ghairi
                                </button>
                            </div>
                        </form>
                    @else
                        <p class="mt-4 text-xs text-slate-500">Huna mamlaka ya kuamua ombi hili.</p>
                    @endcan
                </div>
            @empty
                <p class="py-6 text-center text-slate-500">Hakuna maombi yanayosubiri.</p>
            @endforelse
        </div>

        <div class="mt-4">{{ $pending->links() }}</div>
    </x-card>
@endsection
