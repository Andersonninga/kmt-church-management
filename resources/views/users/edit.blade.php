@extends('layouts.app')

@section('title', 'Hariri Mtumiaji: '.$user->name)

@section('content')
    <form method="POST" action="{{ route('users.update', $user) }}" class="mx-auto max-w-4xl space-y-6">
        @csrf @method('PUT')
        @include('users._form')
        <div class="flex justify-end gap-2">
            <a href="{{ route('users.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Ghairi</a>
            <button class="rounded-md bg-sky-500 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-600">Hifadhi</button>
        </div>
    </form>

    @can('sendPasswordReset', $user)
        <div class="mx-auto mt-6 max-w-4xl rounded-lg border border-sky-200 bg-sky-50/70 p-5">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h3 class="text-sm font-semibold text-sky-900">Kurejesha Nenosiri kwa Barua Pepe</h3>
                    <p class="mt-1 text-xs text-sky-800">
                        Mtumiaji atapokea link kwenye barua pepe yake (<strong>{{ $user->email }}</strong>) ili aweke nenosiri jipya yeye mwenyewe.
                    </p>
                </div>
                <form method="POST" action="{{ route('users.send-password-reset', $user) }}"
                      onsubmit="return confirm(@js('Tuma link ya kurejesha nenosiri kwenda '.$user->email.'?'))">
                    @csrf
                    <button type="submit" class="rounded-md bg-sky-600 px-4 py-2 text-xs font-semibold text-white hover:bg-sky-700">
                        Tuma Link ya Kureset Nenosiri
                    </button>
                </form>
            </div>
        </div>
    @endcan

    @can('delete', $user)
        <div class="mx-auto mt-6 max-w-4xl rounded-lg border border-rose-200 bg-rose-50/70 p-5">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h3 class="text-sm font-semibold text-rose-800">Futa Akaunti ya Mtumiaji</h3>
                    <p class="mt-1 text-xs text-rose-700">
                        Akaunti ya <strong>{{ $user->name }}</strong> ({{ $user->email }}) itafutwa kabisa na ngazi yake husika. Kumbukumbu za ukaguzi na data za kanisa zitaendelea kuhifadhiwa.
                    </p>
                </div>
                <form method="POST" action="{{ route('users.destroy', $user) }}"
                      onsubmit="return confirm(@js('Una uhakika unataka kufuta akaunti ya '.$user->name.' ('.$user->email.')? Hatua hii haiwezi kurudishwa nyuma.'))">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-md bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700">
                        Futa Akaunti
                    </button>
                </form>
            </div>
        </div>
    @endcan
@endsection
