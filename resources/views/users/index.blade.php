@extends('layouts.app')

@section('title', 'Watumiaji na Mamlaka / Users & Assignments')

@section('content')
    <x-card>
        <form method="GET" class="flex flex-wrap gap-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Tafuta jina au barua pepe" class="w-full min-w-0 rounded-md border border-slate-300 px-3 py-2 text-sm sm:w-auto sm:flex-1">
            <select name="role" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm sm:w-auto">
                <option value="">Majukumu yote</option>
                @foreach (App\Enums\UserRole::cases() as $role)
                    <option value="{{ $role->value }}" @selected(request('role') === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </select>
            <button class="rounded-md bg-slate-700 px-4 py-2 text-sm text-white">Chuja</button>
            @can('create', App\Models\User::class)
                <a href="{{ route('users.create') }}" class="rounded-md bg-sky-500 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-600">+ Mtumiaji Mpya</a>
            @endcan
        </form>

        @if (($pendingApprovalCount ?? 0) > 0)
            <a href="{{ route('users.pending') }}" class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 hover:bg-amber-100">
                <span>⏳ Kuna <strong>{{ $pendingApprovalCount }}</strong> ombi la akaunti linalosubiri idhini yako.</span>
                <span class="font-semibold underline">Liangalie</span>
            </a>
        @endif
    </x-card>

    <x-card title="Watumiaji ({{ $users->total() }})">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr><th class="px-3 py-2">Jina</th><th class="px-3 py-2 hidden md:table-cell">Cheo</th><th class="px-3 py-2 hidden md:table-cell">Barua pepe</th><th class="px-3 py-2 hidden md:table-cell">Jukumu</th><th class="px-3 py-2 hidden md:table-cell">Kitengo</th><th class="px-3 py-2">Idhini</th><th class="px-3 py-2 hidden md:table-cell">Hali</th><th class="px-3 py-2"></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($users as $u)
                    <tr x-data="{ deactivating: false }">
                        <td class="px-3 py-2 font-medium">
                            <div>{{ $u->name }}</div>
                            @if (! $u->is_active && $u->deactivation_reason)
                                <div class="mt-0.5 text-[11px] font-normal text-rose-700 md:hidden">Sababu: {{ $u->deactivation_reason }}</div>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-slate-600 hidden md:table-cell">{{ $u->title ?: '—' }}</td>
                        <td class="px-3 py-2 hidden md:table-cell">{{ $u->email }}</td>
                        <td class="px-3 py-2 text-xs hidden md:table-cell">{{ $u->role->label() }}</td>
                        <td class="px-3 py-2 hidden md:table-cell">{{ $u->assignmentLabel() }}</td>
                        <td class="px-3 py-2">
                            <x-approval-badge :status="$u->approval_status" />
                        </td>
                        <td class="px-3 py-2 hidden md:table-cell">
                            <x-status-badge :active="$u->is_active" />
                            @if (! $u->is_active && $u->deactivation_reason)
                                <div class="mt-1 max-w-xs text-[11px] text-rose-700">
                                    Sababu: {{ $u->deactivation_reason }}
                                    @if ($u->statusChangedBy)
                                        <span class="text-slate-400">({{ $u->statusChangedBy->name }})</span>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right">
                            <div class="inline-flex flex-wrap items-center justify-end gap-2.5 whitespace-nowrap">
                                @can('update', $u)
                                    <a href="{{ route('users.edit', $u) }}" class="text-xs text-sky-600 hover:underline">Hariri</a>
                                @endcan
                                @can('sendPasswordReset', $u)
                                    <form method="POST" action="{{ route('users.send-password-reset', $u) }}"
                                          onsubmit="return confirm(@js('Tuma link ya kurejesha nenosiri kwenda '.$u->email.'?'))">
                                        @csrf
                                        <button type="submit" class="text-xs text-sky-700 hover:underline">Reset Link</button>
                                    </form>
                                @endcan
                                @can('toggleStatus', $u)
                                    @if ($u->is_active)
                                        <button type="button" @click="deactivating = !deactivating" class="text-xs text-amber-700 hover:underline">Zima</button>
                                    @else
                                        <form method="POST" action="{{ route('users.status', $u) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="text-xs font-medium text-emerald-700 hover:underline">Washa</button>
                                        </form>
                                    @endif
                                @endcan
                                @can('delete', $u)
                                    <form method="POST" action="{{ route('users.destroy', $u) }}"
                                          onsubmit="return confirm(@js('Una uhakika unataka kufuta akaunti ya '.$u->name.' ('.$u->email.')? Hatua hii haiwezi kurudishwa nyuma.'))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-medium text-rose-600 hover:underline">Futa</button>
                                    </form>
                                @endcan
                            </div>
                            @can('toggleStatus', $u)
                                @if ($u->is_active)
                                    <form x-show="deactivating" x-cloak method="POST" action="{{ route('users.status', $u) }}" class="mt-2 flex flex-col gap-1.5 rounded border border-amber-200 bg-amber-50 p-2 text-left">
                                        @csrf @method('PATCH')
                                        <input type="text" name="deactivation_reason" required minlength="5" maxlength="500"
                                               placeholder="Andika sababu ya kuzima…" class="w-48 rounded border border-slate-300 px-2 py-1 text-xs">
                                        <div class="flex gap-2">
                                            <button type="submit" class="rounded bg-amber-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-amber-700">Thibitisha Kuzima</button>
                                            <button type="button" @click="deactivating = false" class="text-[11px] text-slate-600 hover:underline">Ghairi</button>
                                        </div>
                                    </form>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-3 py-6 text-center text-slate-500">Hakuna watumiaji.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $users->links() }}</div>
    </x-card>
@endsection
