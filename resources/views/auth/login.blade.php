<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/kmt-logo.png') }}">
    <title>Ingia — KMT</title>
    <script src="{{ asset('js/kmt.js') }}"></script>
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
        <img src="{{ asset('images/kmt-logo.png') }}" alt="KMT Logo" class="mx-auto mb-3 h-24 w-24 object-contain">
        <div class="text-2xl font-bold text-sky-700">KMT</div>
        <div class="text-sm text-slate-500">{{ __('Kanisa la Mennonite Tanzania') }} — {{ __('Mfumo wa Usimamizi') }}</div>
    </div>

    @include('partials.flash')

    <form method="POST" action="{{ url('/login') }}" class="mt-4 space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-medium text-slate-700" for="email">{{ __('Barua pepe') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                   class="mt-1 w-full rounded-md border-slate-300 border px-3 py-2 focus:border-sky-500 focus:outline-none">
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700" for="password">{{ __('Nenosiri') }}</label>
            <div class="kmt-password-wrap relative mt-1">
                <input id="password" name="password" type="password" required
                       class="w-full rounded-md border-slate-300 border px-3 py-2 pr-10 focus:border-sky-500 focus:outline-none">
                <button type="button" onclick="togglePasswordVisibility(this)" aria-label="Onyesha au ficha nenosiri" aria-pressed="false"
                        class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-slate-700">
                    <svg class="eye-open h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                    <svg class="eye-closed hidden h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.584 10.587A3 3 0 0 0 14.413 14.416M9.878 5.08A9.956 9.956 0 0 1 12 5c4.478 0 8.268 2.943 9.542 7a9.978 9.978 0 0 1-4.132 5.146M6.228 6.228A9.97 9.97 0 0 0 2.458 12c1.274 4.057 5.065 7 9.542 7 1.44 0 2.81-.306 4.048-.855"/>
                    </svg>
                </button>
            </div>
        </div>
        <div class="flex items-center justify-between text-sm">
            <label class="flex items-center gap-2 text-slate-600">
                <input type="checkbox" name="remember" value="1"> {{ __('Nikumbuke') }}
            </label>
            <a href="{{ route('password.request') }}" class="font-medium text-sky-600 hover:underline">{{ __('Nimesahau nenosiri?') }}</a>
        </div>
        <button class="w-full rounded-md bg-sky-500 px-4 py-2 font-semibold text-white hover:bg-sky-600">{{ __('Ingia') }}</button>
    </form>

    <div class="mt-5 border-t border-slate-200 pt-4">
        <div class="mb-2 text-center text-xs text-slate-500">Au ingia / tengeneza akaunti na thibitisha kupitia Google</div>
        <a href="{{ route('auth.google.redirect') }}"
           class="flex w-full items-center justify-center gap-2 rounded-md border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
            <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"/>
                <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
                <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
            </svg>
            Continue with Google
        </a>
    </div>
</div>
</body>
</html>
