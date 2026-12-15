<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/**
 * Forgot password & email reset link handling.
 */
class PasswordResetController extends Controller
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ], [], [
            'email' => 'barua pepe',
        ]);

        $email = strtolower(trim($data['email']));

        try {
            $status = Password::sendResetLink(['email' => $email]);
        } catch (\Throwable $e) {
            $logLine = sprintf('Password reset email failed (%s): %s', get_class($e), $e->getMessage());
            Log::error($logLine);
            try {
                Log::channel('stderr')->error($logLine);
            } catch (\Throwable) {
            }

            return back()->withInput()->with('error', self::describeMailError($e));
        }

        return match ($status) {
            Password::RESET_LINK_SENT => back()->with(
                'success',
                'Link ya kubadilisha nenosiri imetumwa kwenye barua pepe yako. Tafadhali angalia Inbox au Spam.'
            ),
            Password::RESET_THROTTLED => back()->withInput()->withErrors([
                'email' => 'Tafadhali subiri dakika moja kabla ya kuomba link nyingine.',
            ]),
            default => back()->withInput()->withErrors([
                'email' => 'Hatukupata akaunti yenye barua pepe hiyo.',
            ]),
        };
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ], [], [
            'email' => 'barua pepe',
            'password' => 'nenosiri jipya',
        ]);

        $credentials['email'] = strtolower(trim($credentials['email']));

        $status = Password::reset($credentials, function (User $user, string $password): void {
            $user->forceFill([
                'password' => $password,
                'has_custom_password' => true,
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
            $this->audit->log('auth.password_reset', $user, "{$user->name} amerejesha nenosiri lake kupitia barua pepe.");
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')
                ->with('success', 'Nenosiri lako limebadilishwa! Sasa unaweza kuingia kwa nenosiri jipya.');
        }

        return back()->withInput($request->only('email'))->withErrors([
            'email' => 'Link ya kurejesha nenosiri si sahihi au muda wake umeisha. Tafadhali omba link mpya.',
        ]);
    }

    public static function describeMailError(\Throwable $e): string
    {
        $msg = preg_replace('/:\/\/([^:\s]+):([^@\s]+)@/', '://$1:***@', $e->getMessage()) ?? $e->getMessage();

        if (preg_match('/Connection could not be established|timed out|Network is unreachable|Connection refused|Unable to connect/i', $msg)) {
            return 'Imeshindikana kuunganisha na seva ya SMTP (Railway Free/Trial/Hobby huzuia port za SMTP 587/465). Tumia HTTPS Email API kama Brevo (MAIL_MAILER=brevo na BREVO_API_KEY) au Resend (MAIL_MAILER=resend na RESEND_API_KEY).';
        }

        if (preg_match('/535|Authentication|Username and Password not accepted|Invalid login|unauthorized|401/i', $msg)) {
            return 'Imeshindikana kuthibitisha akaunti ya barua pepe. Hakikisha MAIL_USERNAME / MAIL_PASSWORD (App Password) au API Key iko sahihi.';
        }

        if (str_contains($msg, 'BREVO_API_KEY') || str_contains($msg, 'RESEND_API_KEY')) {
            return $msg;
        }

        return 'Imeshindikana kutuma barua pepe ya kurejesha nenosiri: '.Str::limit($msg, 180);
    }
}
