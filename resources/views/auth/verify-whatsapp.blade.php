<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/kmt-logo.png') }}">
    <title>Thibitisha WhatsApp — KMT</title>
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
</head>
<body class="min-h-screen flex items-center justify-center p-4 bg-sky-900"
      style="background-image: linear-gradient(rgba(6, 82, 142, 0.70), rgba(2, 36, 63, 0.80)), url('{{ asset('images/login-bg.jpg') }}'); background-size: cover; background-position: center; background-repeat: no-repeat;">
<div class="w-full max-w-md rounded-xl bg-white/95 backdrop-blur-sm p-8 shadow-2xl">
    <div class="mb-6 text-center">
        <img src="{{ asset('images/kmt-logo.png') }}" alt="KMT Logo" class="mx-auto mb-3 h-20 w-20 object-contain">
        <div class="text-xl font-bold text-sky-700">Thibitisha Namba ya WhatsApp</div>
        <div class="mt-1 text-xs text-slate-600">Tumetuma kodi ya tarakimu 6 kwenda <strong>{{ $maskedPhone }}</strong></div>
    </div>

    @include('partials.flash')

    <form method="POST" action="{{ route('verify.whatsapp.submit') }}" class="mt-4 space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-medium text-slate-700" for="code">Kodi ya Uthibitisho (6 digits)</label>
            <input id="code" name="code" type="text" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" required autofocus
                   placeholder="123456"
                   class="mt-1 w-full rounded-md border border-slate-300 px-3 py-3 text-center font-mono text-2xl tracking-[0.4em] focus:border-sky-500 focus:outline-none">
        </div>
        <button class="w-full rounded-md bg-sky-500 px-4 py-2.5 font-semibold text-white hover:bg-sky-600">
            Thibitisha na Ingia
        </button>
    </form>

    <form method="POST" action="{{ route('verify.whatsapp.resend') }}" class="mt-4 text-center">
        @csrf
        <button class="text-sm font-medium text-sky-600 hover:underline">Hujapata kodi? Tuma Kodi Tena</button>
    </form>

    <div class="mt-4 text-center text-xs text-slate-500">
        <a href="{{ route('register') }}" class="hover:underline">← Rudi kwenye fomu ya usajili</a>
    </div>
</div>
</body>
</html>
