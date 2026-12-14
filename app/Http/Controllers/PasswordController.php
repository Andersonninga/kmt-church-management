<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * First-time password setup (after Google sign-in) and in-app password change.
 */
class PasswordController extends Controller
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function showSetup(Request $request): View|RedirectResponse
    {
        if ($request->user()->has_custom_password) {
            return redirect()->route('password.edit');
        }

        return view('auth.setup-password', ['user' => $request->user()]);
    }

    public function storeSetup(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->has_custom_password) {
            return redirect()->route('password.edit');
        }

        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [], [
            'password' => 'nenosiri jipya',
        ]);

        $user->forceFill([
            'password' => $data['password'],
            'has_custom_password' => true,
        ])->save();

        $this->audit->log('auth.password_set', $user, "{$user->name} ameweka nenosiri lake la kuingia.");

        return redirect()->route('dashboard')
            ->with('success', 'Nenosiri lako limehifadhiwa! Sasa unaweza kuingia pia kwa barua pepe na nenosiri.');
    }

    public function edit(Request $request): View
    {
        return view('account.password', [
            'user' => $request->user(),
            'hasCustomPassword' => (bool) $request->user()->has_custom_password,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $wasCustom = (bool) $user->has_custom_password;

        $rules = [
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
        $attributes = [
            'password' => 'nenosiri jipya',
        ];

        if ($wasCustom) {
            $rules['current_password'] = ['required', 'string'];
            $attributes['current_password'] = 'nenosiri la sasa';
        }

        $data = $request->validate($rules, [], $attributes);

        if ($wasCustom && ! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Nenosiri la sasa uliloingiza si sahihi.',
            ]);
        }

        $user->forceFill([
            'password' => $data['password'],
            'has_custom_password' => true,
        ])->save();

        $this->audit->log(
            $wasCustom ? 'auth.password_changed' : 'auth.password_set',
            $user,
            $wasCustom ? "{$user->name} amebadilisha nenosiri lake." : "{$user->name} ameweka nenosiri lake la kuingia."
        );

        return redirect()->route('password.edit')
            ->with('success', $wasCustom ? 'Nenosiri lako limebadilishwa kwa mafanikio.' : 'Nenosiri lako limehifadhiwa kwa mafanikio.');
    }
}
