@extends('layouts.app')

@section('title', $hasCustomPassword ? __('Badili Nenosiri') : __('Weka Nenosiri'))

@section('content')
<div class="mx-auto max-w-xl rounded-lg bg-white p-6 shadow-sm">
    <div class="mb-5 border-b border-slate-200 pb-4">
        <h2 class="text-lg font-semibold text-slate-800">
            {{ $hasCustomPassword ? __('Badili Nenosiri Lako') : __('Weka Nenosiri Lako') }}
        </h2>
        <p class="mt-1 text-sm text-slate-500">
            {{ $user->name }} · <span class="font-medium text-sky-700">{{ $user->email }}</span>
        </p>
    </div>

    @if (! $hasCustomPassword)
        <div class="mb-4 rounded-md border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
            {{ __('Ulijiunga kupitia Google na bado hujaweka nenosiri lako binafsi. Weka nenosiri hapa bila kuhitaji nenosiri la zamani.') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        @if ($hasCustomPassword)
            <div>
                <label class="block text-sm font-medium text-slate-700" for="current_password">{{ __('Nenosiri la Sasa') }} <span class="text-red-600">*</span></label>
                <div class="kmt-password-wrap relative mt-1">
                    <input id="current_password" name="current_password" type="password" required autofocus
                           class="w-full rounded-md border border-slate-300 px-3 py-2 pr-10 text-sm focus:border-sky-500 focus:outline-none">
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
        @endif

        <div>
            <label class="block text-sm font-medium text-slate-700" for="password">{{ __('Nenosiri Jipya') }} <span class="text-red-600">*</span></label>
            <div class="kmt-password-wrap relative mt-1">
                <input id="password" name="password" type="password" required {{ ! $hasCustomPassword ? 'autofocus' : '' }}
                       class="w-full rounded-md border border-slate-300 px-3 py-2 pr-10 text-sm focus:border-sky-500 focus:outline-none">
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
            <p class="mt-1 text-xs text-slate-500">{{ __('Angalau herufi 8 zinazojumuisha herufi na namba.') }}</p>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700" for="password_confirmation">{{ __('Thibitisha Nenosiri Jipya') }} <span class="text-red-600">*</span></label>
            <div class="kmt-password-wrap relative mt-1">
                <input id="password_confirmation" name="password_confirmation" type="password" required
                       class="w-full rounded-md border border-slate-300 px-3 py-2 pr-10 text-sm focus:border-sky-500 focus:outline-none">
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

        <div class="pt-2">
            <button class="rounded-md bg-sky-500 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-600">
                {{ $hasCustomPassword ? __('Badili Nenosiri') : __('Hifadhi Nenosiri') }}
            </button>
        </div>
    </form>
</div>
@endsection
