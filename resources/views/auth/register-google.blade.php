<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/kmt-logo.png') }}">
    <title>Kamilisha Usajili wa Google — KMT</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        sky: {
                            50: '#eff6fc', 100: '#dcebf8', 200: '#bddaf2', 300: '#8cc0e9',
                            400: '#519edc', 500: '#06528e', 600: '#05467a', 700: '#043a66',
                            800: '#032f52', 900: '#02243f',
                        }
                    }
                }
            }
        }
    </script>
    <script src="{{ asset('js/kmt.js') }}"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none !important}</style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 bg-sky-900"
      style="background-image: linear-gradient(rgba(6, 82, 142, 0.70), rgba(2, 36, 63, 0.80)), url('{{ asset('images/login-bg.jpg') }}'); background-size: cover; background-position: center; background-repeat: no-repeat;">
<div class="w-full max-w-2xl rounded-xl bg-white/95 backdrop-blur-sm p-8 shadow-2xl">
    <div class="mb-6 text-center">
        <img src="{{ asset('images/kmt-logo.png') }}" alt="KMT Logo" class="mx-auto mb-2 h-16 w-16 object-contain">
        <div class="text-xl font-bold text-sky-700">Kamilisha Usajili — KMT</div>
        <div class="mt-1 text-xs text-slate-600">
            Akaunti yako ya Google (<strong class="text-sky-700">{{ $pending['email'] }}</strong>) imethibitishwa ✓
        </div>
    </div>

    @include('partials.flash')

    @php
        $selectorConfig = [
            'level' => 'tawi',
            'diocese' => old('diocese_id'),
            'jimbo' => old('jimbo_id'),
            'tawi' => old('tawi_id'),
            'urls' => [
                'dioceses' => route('register.options.dioceses'),
                'majimbo' => route('register.options.majimbo', ['diocese' => '__ID__']),
                'tawis' => route('register.options.tawis', ['jimbo' => '__ID__']),
            ],
        ];
    @endphp

    <form method="POST" action="{{ route('auth.google.complete.submit') }}" class="mt-4 space-y-4" x-data="{ role: @js(old('role', 'tawi_admin')) }">
        @csrf
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="block text-sm font-medium text-slate-700" for="name">Jina Kamili <span class="text-red-600">*</span></label>
                <input id="name" name="name" type="text" value="{{ old('name', $pending['name']) }}" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700" for="title">{{ __('Cheo') }}</label>
                <input id="title" name="title" type="text" value="{{ old('title') }}" placeholder="Mf. Askofu, Katibu Mkuu, Mchungaji, Mhasibu" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Barua pepe (Google Verified)</label>
                <input type="email" value="{{ $pending['email'] }}" disabled class="mt-1 w-full rounded-md border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-600">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700" for="phone">Simu (hiari)</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" placeholder="0712345678" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-slate-700" for="role">Ngazi Yako <span class="text-red-600">*</span></label>
                <select id="role" name="role" x-model="role" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                    @foreach ($roles as $r)
                        <option value="{{ $r->value }}">{{ $r->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div x-show="role === 'national_admin'" x-cloak class="rounded-lg border border-sky-200 bg-sky-50 p-4 text-xs text-sky-800">
            Umechagua <strong>KMT Baraza Kuu (Ngazi ya Taifa)</strong> — huhitaji kuchagua Dayosisi, Jimbo au Tawi.
        </div>

        <div x-show="role !== 'national_admin'" x-cloak class="rounded-lg border border-slate-200 bg-slate-50 p-4" x-data="orgSelector(@js($selectorConfig))">
            <div class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-600">Chagua Kitengo Chako</div>
            <div class="grid gap-3 md:grid-cols-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700">Dayosisi <span class="text-red-600">*</span></label>
                    <select name="diocese_id" x-model="diocese" @change="loadMajimbo(true)" :required="role !== 'national_admin'" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-2.5 py-2 text-sm">
                        <option value="">— Chagua Dayosisi —</option>
                        <template x-for="d in dioceses" :key="d.id">
                            <option :value="String(d.id)" :selected="String(d.id) === diocese" x-text="d.name"></option>
                        </template>
                    </select>
                </div>
                <div x-show="role === 'jimbo_admin' || role === 'tawi_admin'" x-cloak>
                    <label class="block text-xs font-medium text-slate-700">Jimbo <span class="text-red-600">*</span></label>
                    <select name="jimbo_id" x-model="jimbo" @change="loadTawis(true)" :disabled="!diocese" :required="role === 'jimbo_admin' || role === 'tawi_admin'" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-2.5 py-2 text-sm disabled:bg-slate-100">
                        <option value="">— Chagua Jimbo —</option>
                        <template x-for="j in majimbo" :key="j.id">
                            <option :value="String(j.id)" :selected="String(j.id) === jimbo" x-text="j.name"></option>
                        </template>
                    </select>
                </div>
                <div x-show="role === 'tawi_admin'" x-cloak>
                    <label class="block text-xs font-medium text-slate-700">Tawi <span class="text-red-600">*</span></label>
                    <select name="tawi_id" x-model="tawi" :disabled="!jimbo" :required="role === 'tawi_admin'" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-2.5 py-2 text-sm disabled:bg-slate-100">
                        <option value="">— Chagua Tawi —</option>
                        <template x-for="t in tawis" :key="t.id">
                            <option :value="String(t.id)" :selected="String(t.id) === tawi" x-text="t.name"></option>
                        </template>
                    </select>
                </div>
            </div>
            @error('org_unit')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <button class="w-full rounded-md bg-sky-500 px-4 py-2.5 font-semibold text-white hover:bg-sky-600">
            Kamilisha Usajili & Ingia
        </button>

        <div class="text-center text-xs text-slate-500">
            <a href="{{ route('login') }}" class="hover:underline">← Rudi kwenye ukurasa wa kuingia</a>
        </div>
    </form>
</div>
</body>
</html>
