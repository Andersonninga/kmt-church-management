@php
    use App\Enums\UserRole;
    $authUser = auth()->user();
    $navClass = fn (bool $active) => 'flex items-center gap-2 rounded-md px-3 py-2 text-sm '.($active ? 'bg-sky-700 text-white font-semibold shadow-sm' : 'text-white/95 hover:bg-sky-600');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/kmt-logo.png') }}">
    <title>@yield('title', 'Dashibodi') — KMT</title>
    {{-- NOTE: CDN builds for quick setup. For production/offline use, compile Tailwind & Alpine with Vite. --}}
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
    <script src="{{ asset('js/kmt.js') }}"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none !important}</style>
</head>
<body class="bg-slate-100 text-slate-800 antialiased">
<div class="min-h-screen flex" x-data="{ nav: false }">
    {{-- Sidebar --}}
    {{-- The drawer hides itself with plain CSS, so a slow or blocked Alpine CDN
         cannot leave it parked on top of the page on a phone. Alpine only adds
         an inline transform to open it, which always wins over the classes. --}}
    <aside class="fixed inset-y-0 left-0 z-30 w-64 -translate-x-full transform bg-sky-500 transition md:static md:translate-x-0"
           :style="nav ? 'transform: translateX(0)' : ''">
        <div class="flex items-center gap-3 px-4 py-4 border-b border-sky-400/60">
            <img src="{{ asset('images/kmt-logo.png') }}" alt="KMT Logo" class="h-12 w-12 rounded-full bg-white p-0.5 object-contain shadow-sm shrink-0">
            <div>
                <div class="text-lg font-bold text-white leading-tight">KMT</div>
                <div class="text-xs text-sky-50">{{ __('Kanisa la Mennonite Tanzania') }}</div>
            </div>
        </div>
        <nav class="space-y-1 overflow-y-auto p-3" style="max-height:calc(100vh - 5rem)" @click="nav = false">
            <a href="{{ route('organization.dashboard') }}" class="{{ $navClass(request()->routeIs('organization.dashboard')) }}">
                🏛️ {{ $authUser->isNational() ? __('Dashibodi ya Muundo wa Taifa') : __('Muundo wa Kanisa') }}
            </a>

            <div class="pt-3 pb-1 px-3 text-[11px] uppercase tracking-wider text-sky-100">{{ __('Usajili wa Muundo') }}</div>

            @can('viewAny', App\Models\Diocese::class)
                @if($authUser->isNational())
                    <a href="{{ route('dioceses.index') }}" class="{{ $navClass(request()->routeIs('dioceses.*')) }}">⛪ {{ __('Usajili wa Dayosisi / Diocese Management') }}</a>
                @elseif($authUser->diocese_id)
                    <a href="{{ route('dioceses.show', $authUser->diocese_id) }}" class="{{ $navClass(request()->routeIs('dioceses.*')) }}">⛪ {{ __('Dayosisi Yangu') }}</a>
                @endif
            @endcan

            @can('viewAny', App\Models\Jimbo::class)
                @if($authUser->role === UserRole::JimboAdmin && $authUser->jimbo_id)
                    <a href="{{ route('majimbo.show', $authUser->jimbo_id) }}" class="{{ $navClass(request()->routeIs('majimbo.*')) }}">🗺️ {{ __('Jimbo Langu') }}</a>
                @else
                    <a href="{{ route('majimbo.index') }}" class="{{ $navClass(request()->routeIs('majimbo.*')) }}">🗺️ {{ __('Majimbo') }}</a>
                @endif
            @endcan

            @if($authUser->role === UserRole::TawiAdmin && $authUser->tawi_id)
                <a href="{{ route('tawis.show', $authUser->tawi_id) }}" class="{{ $navClass(request()->routeIs('tawis.*')) }}">🏠 {{ __('Tawi Langu') }}</a>
            @else
                <a href="{{ route('tawis.index') }}" class="{{ $navClass(request()->routeIs('tawis.*')) }}">🏠 {{ __('Matawi') }}</a>
            @endif

            <a href="{{ route('transfers.index') }}" class="{{ $navClass(request()->routeIs('transfers.*')) }}">🔁 {{ __('Uhamisho / Transfers') }}</a>
            <a href="{{ route('leaders.index') }}" class="{{ $navClass(request()->routeIs('leaders.*')) }}">👔 {{ __('Viongozi / Leaders') }}</a>
            <a href="{{ route('departments.index') }}" class="{{ $navClass(request()->routeIs('departments.*')) }}">🏢 {{ __('Idara / Departments') }}</a>

            <div class="pt-3 pb-1 px-3 text-[11px] uppercase tracking-wider text-sky-100">{{ __('Huduma') }}</div>
            <a href="{{ route('services.index') }}" class="{{ $navClass(request()->routeIs('services.*')) }}">⛪ {{ __('Ibada / Services') }}</a>
            <a href="{{ route('members.index') }}" class="{{ $navClass(request()->routeIs('members.*')) }}">👥 {{ __('Washirika / Members') }}</a>
            <a href="{{ route('finance.index') }}" class="{{ $navClass(request()->routeIs('finance.*')) }}">💰 {{ __('Fedha / Finance') }}</a>
            <a href="{{ route('projects.index') }}" class="{{ $navClass(request()->routeIs('projects.*')) }}">🛠️ {{ __('Miradi / Projects') }}</a>

            <div class="pt-3 pb-1 px-3 text-[11px] uppercase tracking-wider text-sky-100">{{ __('Mfumo') }}</div>
            @can('viewAny', App\Models\User::class)
                <a href="{{ route('users.index') }}" class="{{ $navClass(request()->routeIs('users.index') || request()->routeIs('users.create') || request()->routeIs('users.edit')) }}">🔐 {{ __('Watumiaji / Users') }}</a>
            @endcan
            @can('viewPendingApprovals', App\Models\User::class)
                <a href="{{ route('users.pending') }}" class="{{ $navClass(request()->routeIs('users.pending')) }}">
                    <span>⏳ {{ __('Maombi ya Akaunti') }}</span>
                    @if (($pendingApprovalCount ?? 0) > 0)
                        <span class="ml-auto inline-flex min-w-[1.25rem] justify-center rounded-full bg-amber-400 px-1.5 py-0.5 text-[11px] font-bold text-amber-950">{{ $pendingApprovalCount }}</span>
                    @endif
                </a>
            @endcan
            @can('viewAuditLogs')
                <a href="{{ route('audit-logs.index') }}" class="{{ $navClass(request()->routeIs('audit-logs.*')) }}">📜 {{ __('Kumbukumbu za Ukaguzi') }}</a>
            @endcan
            <a href="{{ route('password.edit') }}" class="{{ $navClass(request()->routeIs('password.*')) }}">🔑 {{ $authUser->has_custom_password ? __('Badili Nenosiri') : __('Weka Nenosiri') }}</a>
        </nav>
    </aside>
    <div x-show="nav" x-cloak @click="nav=false" class="fixed inset-0 z-20 bg-black/40 md:hidden"></div>

    <div class="flex-1 min-w-0">
        <header class="flex items-center justify-between gap-2 bg-white px-3 py-3 shadow-sm sm:px-4 md:px-6">
            <div class="flex min-w-0 items-center gap-2 sm:gap-3">
                <button type="button" class="md:hidden shrink-0 rounded border px-2 py-1" @click.stop="nav = !nav">☰</button>
                <h1 class="truncate text-base font-semibold text-slate-800 sm:text-lg">@yield('title', 'Dashibodi')</h1>
            </div>
            <div class="flex shrink-0 items-center gap-2 text-sm sm:gap-4">
                <div class="inline-flex rounded-md border border-slate-300 overflow-hidden text-xs font-semibold">
                    <a href="{{ route('locale.switch', 'sw') }}" class="px-2.5 py-1 {{ app()->getLocale() === 'sw' ? 'bg-sky-500 text-white' : 'bg-white text-slate-600 hover:bg-slate-50' }}">SW</a>
                    <a href="{{ route('locale.switch', 'en') }}" class="px-2.5 py-1 {{ app()->getLocale() === 'en' ? 'bg-sky-500 text-white' : 'bg-white text-slate-600 hover:bg-slate-50' }}">EN</a>
                </div>
                <div class="hidden max-w-[16rem] text-right lg:block">
                    <div class="truncate font-medium">{{ $authUser->name }}</div>
                    <div class="truncate text-xs text-slate-500">{{ $authUser->role->label() }} · {{ $authUser->assignmentLabel() }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="rounded-md border border-slate-300 px-2.5 py-1.5 text-slate-600 hover:bg-slate-50 sm:px-3">{{ __('Toka') }}</button>
                </form>
            </div>
        </header>

        <main class="p-4 md:p-6 space-y-6">
            @hasSection('breadcrumbs')
                <nav class="text-xs text-slate-500">@yield('breadcrumbs')</nav>
            @endif
            @if(! $authUser->has_custom_password && ! request()->routeIs('password.*'))
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    <span>{{ __('Bado hujaweka nenosiri lako binafsi. Weka nenosiri ili uweze kuingia pia bila Google.') }}</span>
                    <a href="{{ route('password.edit') }}" class="rounded-md bg-sky-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-sky-600">{{ __('Weka Nenosiri') }}</a>
                </div>
            @endif
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
