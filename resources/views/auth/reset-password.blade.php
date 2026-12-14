<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/kmt-logo.png') }}">
    <title>{{ __('Rejesha Nenosiri') }} — KMT</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        sky: {
                            50: '#eff6fc',
                            100: '#dcebf8',
                            200: '#bddaf2',
                            300: '#8cc0e9',
                            400: '#519edc',
                            500: '#06528e',
                            600: '#05467a',
                            700: '#043a66',
                            800: '#032f52',
                            900: '#02243f',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="min-h-screen flex items-center justify-center p-4 bg-sky-900"
      style="background-image: linear-gradient(rgba(6, 82, 142, 0.70), rgba(2, 36, 63, 0.80)), url('{{ asset('images/login-bg.jpg') }}'); background-size: cover; background-position: center; background-repeat: no-repeat;">
<div class="w-full max-w-md rounded-xl bg-white/95 backdrop-blur-sm p-8 shadow-2xl">
    <div class="mb-6 text-center">
        <div class="mb-3 flex justify-end">
            <div class="inline-flex rounded-md border border-slate-300 overflow-hidden text-xs font-semibold">
                <a href="{{ route('locale.switch', 'sw') }}" class="px-2.5 py-1 {{ app()->getLocale() === 'sw' ? 'bg-sky-500 text-white' : 'bg-white text-slate-600 hover:bg-slate-50' }}">Kiswahili</a>
                <a href="{{ route('locale.switch', 'en') }}" class="px-2.5 py-1 {{ app()->getLocale() === 'en' ? 'bg-sky-500 text-white' : 'bg-white text-slate-600 hover:bg-slate-50' }}">English</a>
            </div>
        </div>
        <img src="{{ asset('images/kmt-logo.png') }}" alt="KMT Logo" class="mx-auto mb-3 h-20 w-20 object-contain">
        <div class="text-xl font-bold text-sky-700">{{ __('Weka Nenosiri Jipya') }}</div>
        <div class="text-xs text-slate-500">{{ __('Kanisa la Mennonite Tanzania') }} — {{ __('Mfumo wa Usimamizi') }}</div>
    </div>

    @include('partials.flash')

    <form method="POST" action="{{ route('password.reset.update') }}" class="mt-4 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label class="block text-sm font-medium text-slate-700" for="email">{{ __('Barua pepe') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autofocus
                   class="mt-1 w-full rounded-md border-slate-300 border px-3 py-2 focus:border-sky-500 focus:outline-none">
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700" for="password">{{ __('Nenosiri Jipya') }}</label>
            <input id="password" name="password" type="password" required
                   class="mt-1 w-full rounded-md border-slate-300 border px-3 py-2 focus:border-sky-500 focus:outline-none">
            <p class="mt-1 text-xs text-slate-500">{{ __('Angalau herufi 8 zinazojumuisha herufi na namba.') }}</p>
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700" for="password_confirmation">{{ __('Thibitisha Nenosiri Jipya') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required
                   class="mt-1 w-full rounded-md border-slate-300 border px-3 py-2 focus:border-sky-500 focus:outline-none">
        </div>
        <button class="w-full rounded-md bg-sky-500 px-4 py-2.5 font-semibold text-white hover:bg-sky-600">
            {{ __('Hifadhi Nenosiri Jipya') }}
        </button>
    </form>

    <div class="mt-5 border-t border-slate-200 pt-4 text-center text-xs text-slate-500">
        <a href="{{ route('login') }}" class="text-sky-600 hover:underline">← {{ __('Rudi kwenye ukurasa wa kuingia') }}</a>
    </div>
</div>
</body>
</html>
