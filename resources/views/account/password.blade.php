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
                <input id="current_password" name="current_password" type="password" required autofocus
                       class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
            </div>
        @endif

        <div>
            <label class="block text-sm font-medium text-slate-700" for="password">{{ __('Nenosiri Jipya') }} <span class="text-red-600">*</span></label>
            <input id="password" name="password" type="password" required {{ ! $hasCustomPassword ? 'autofocus' : '' }}
                   class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
            <p class="mt-1 text-xs text-slate-500">{{ __('Angalau herufi 8 zinazojumuisha herufi na namba.') }}</p>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700" for="password_confirmation">{{ __('Thibitisha Nenosiri Jipya') }} <span class="text-red-600">*</span></label>
            <input id="password_confirmation" name="password_confirmation" type="password" required
                   class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
        </div>

        <div class="pt-2">
            <button class="rounded-md bg-sky-500 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-600">
                {{ $hasCustomPassword ? __('Badili Nenosiri') : __('Hifadhi Nenosiri') }}
            </button>
        </div>
    </form>
</div>
@endsection
