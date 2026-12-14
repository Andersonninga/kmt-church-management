<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Http\Controllers\GoogleAuthController as GoogleAuth;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::lower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Majaribio mengi mno. Jaribu tena baada ya sekunde '.RateLimiter::availableIn($throttleKey).'.',
            ]);
        }

        $signInGuards = [
            'is_active' => true,
            'approval_status' => ApprovalStatus::Approved->value,
        ];

        if (! Auth::attempt($credentials + $signInGuards, $request->boolean('remember'))) {
            // Only someone who already proved the password gets told WHY the
            // account cannot sign in; everyone else gets the generic answer.
            $this->failWithAccountState($credentials);

            RateLimiter::hit($throttleKey);
            throw ValidationException::withMessages(['email' => 'Barua pepe au nenosiri si sahihi, au akaunti imesitishwa.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->save();
        $this->audit->log('auth.login', $user, "{$user->name} ameingia kwenye mfumo.");

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Explain a blocked sign-in, but only to someone holding the right password.
     *
     * @param  array{email: string, password: string}  $credentials
     */
    private function failWithAccountState(array $credentials): void
    {
        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return;
        }

        if ($user->isPendingApproval()) {
            throw ValidationException::withMessages(['email' => GoogleAuth::PENDING_MESSAGE]);
        }

        if ($user->isRejected()) {
            throw ValidationException::withMessages(['email' => GoogleAuth::REJECTED_MESSAGE]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages(['email' => 'Akaunti yako imesitishwa. Wasiliana na msimamizi.']);
        }
    }

    public function logout(Request $request): RedirectResponse
    {
        if ($user = $request->user()) {
            $this->audit->log('auth.logout', $user, "{$user->name} ametoka kwenye mfumo.");
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
