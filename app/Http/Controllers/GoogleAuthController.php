<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\Tawi;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Notifications\AccountAwaitingApprovalNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Google OAuth 2.0 ("Continue with Google") for verified login & registration.
 */
class GoogleAuthController extends Controller
{
    public const PENDING_MESSAGE = 'Ombi lako limepokelewa. Akaunti yako inasubiri idhini ya msimamizi, na utapata barua pepe mara itakapoidhinishwa.';

    public const REJECTED_MESSAGE = 'Ombi lako la kujiunga halikukubaliwa. Wasiliana na msimamizi wa ngazi yako.';

    public const SELF_ROLES = [
        UserRole::NationalAdmin,
        UserRole::DioceseAdmin,
        UserRole::JimboAdmin,
        UserRole::TawiAdmin,
    ];

    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->isConfigured()) {
            return redirect()->route('login')
                ->with('error', 'Google verification haijaunganishwa bado. Weka GOOGLE_CLIENT_ID na GOOGLE_CLIENT_SECRET kwenye Railway Variables.');
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        $query = http_build_query([
            'client_id' => config('kmt.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            return redirect()->route('login')->with('error', 'Uthibitisho wa Google umesitishwa.');
        }

        $expectedState = (string) $request->session()->pull('google_oauth_state');
        if ($expectedState === '' || ! hash_equals($expectedState, (string) $request->input('state'))) {
            return redirect()->route('login')->with('error', 'Ombi la Google halikuweza kuthibitishwa. Jaribu tena.');
        }

        if (! $request->filled('code')) {
            return redirect()->route('login')->with('error', 'Hakuna kodi ya uthibitisho iliyopokelewa kutoka Google.');
        }

        $tokenResponse = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'code' => $request->input('code'),
            'client_id' => config('kmt.google.client_id'),
            'client_secret' => config('kmt.google.client_secret'),
            'redirect_uri' => $this->redirectUri(),
            'grant_type' => 'authorization_code',
        ]);

        if (! $tokenResponse->successful() || ! $tokenResponse->json('access_token')) {
            Log::error('Google OAuth token exchange failed: '.$tokenResponse->body());

            return redirect()->route('login')->with('error', 'Imeshindikana kuthibitisha akaunti na Google. Jaribu tena.');
        }

        $userInfoResponse = Http::withToken($tokenResponse->json('access_token'))
            ->timeout(15)
            ->get('https://openidconnect.googleapis.com/v1/userinfo');

        if (! $userInfoResponse->successful()) {
            return redirect()->route('login')->with('error', 'Imeshindikana kupata taarifa za akaunti kutoka Google.');
        }

        $profile = $userInfoResponse->json();
        $googleId = (string) ($profile['sub'] ?? '');
        $email = strtolower(trim((string) ($profile['email'] ?? '')));
        $emailVerified = (bool) ($profile['email_verified'] ?? false);
        $name = trim((string) ($profile['name'] ?? $email));

        if ($googleId === '' || $email === '' || ! $emailVerified) {
            return redirect()->route('login')->with('error', 'Barua pepe yako ya Google haijathibitishwa.');
        }

        // Existing user by google_id or email
        $user = User::query()
            ->where('google_id', $googleId)
            ->orWhere('email', $email)
            ->first();

        if ($user) {
            if ($user->isPendingApproval()) {
                return redirect()->route('login')->with('info', self::PENDING_MESSAGE);
            }

            if ($user->isRejected()) {
                return redirect()->route('login')->with('error', self::REJECTED_MESSAGE);
            }

            if (! $user->is_active) {
                return redirect()->route('login')->with('error', 'Akaunti yako imesitishwa. Wasiliana na msimamizi.');
            }

            $user->forceFill([
                'google_id' => $googleId,
                'email_verified_at' => $user->email_verified_at ?? now(),
                'last_login_at' => now(),
            ])->save();

            Auth::login($user, true);
            $request->session()->regenerate();

            $this->audit->log('auth.google_login', $user, "{$user->name} ameingia kupitia Google.");

            if (! $user->has_custom_password) {
                return redirect()->route('password.setup');
            }

            return redirect()->intended(route('dashboard'));
        }

        // New user: complete unit selection (Dayosisi / Jimbo / Tawi)
        $request->session()->put('google_pending_registration', [
            'google_id' => $googleId,
            'email' => $email,
            'name' => $name,
        ]);

        return redirect()->route('auth.google.complete');
    }

    public function showComplete(Request $request): View|RedirectResponse
    {
        $pending = $request->session()->get('google_pending_registration');
        if (! is_array($pending) || empty($pending['email'])) {
            return redirect()->route('login')->with('info', 'Thibitisha akaunti yako na Google kwanza.');
        }

        return view('auth.register-google', [
            'pending' => $pending,
            'roles' => self::SELF_ROLES,
        ]);
    }

    public function complete(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('google_pending_registration');
        if (! is_array($pending) || empty($pending['email']) || empty($pending['google_id'])) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'title' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\s\-()]{7,30}$/'],
            'role' => ['required', Rule::in(array_map(fn (UserRole $r) => $r->value, self::SELF_ROLES))],
            'diocese_id' => ['nullable', 'integer'],
            'jimbo_id' => ['nullable', 'integer'],
            'tawi_id' => ['nullable', 'integer'],
        ], [], [
            'name' => 'jina kamili',
            'title' => 'cheo',
            'phone' => 'simu',
            'role' => 'ngazi ya usimamizi',
        ]);

        $role = UserRole::from($data['role']);
        $assignment = ['diocese_id' => null, 'jimbo_id' => null, 'tawi_id' => null];

        if ($role->requiresUnit()) {
            $unit = match ($role) {
                UserRole::DioceseAdmin => Diocese::query()->active()->find($data['diocese_id'] ?? null),
                UserRole::JimboAdmin => Jimbo::query()->active()->find($data['jimbo_id'] ?? null),
                UserRole::TawiAdmin => Tawi::query()->active()->find($data['tawi_id'] ?? null),
                default => null,
            };

            if ($unit === null) {
                throw ValidationException::withMessages(['org_unit' => 'Tafadhali chagua kitengo halali (Dayosisi, Jimbo au Tawi) unachosimamia.']);
            }

            $assignment[$role->unitColumn()] = $unit->getKey();
        }

        if (User::query()->where('email', $pending['email'])->exists()) {
            $request->session()->forget('google_pending_registration');

            return redirect()->route('login')->with('error', 'Barua pepe hii tayari ina akaunti. Ingia kupitia Google.');
        }

        // Google proves who the person is, not that the church has given them
        // authority over a unit. The account stays dormant until an
        // administrator above that unit approves it.
        $user = User::create([
            'name' => $data['name'],
            'title' => $data['title'] ?? null,
            'email' => $pending['email'],
            'google_id' => $pending['google_id'],
            'email_verified_at' => now(),
            'phone' => $data['phone'] ?? null,
            'password' => Str::random(32),
            'has_custom_password' => false,
            'role' => $role,
            'is_active' => false,
            'approval_status' => ApprovalStatus::Pending,
        ] + $assignment);

        $request->session()->forget('google_pending_registration');

        $this->audit->log('auth.registration_requested', $user,
            "{$user->name} ({$user->email}) ameomba akaunti ya {$role->label()} kwenye {$user->assignmentLabel()}. Inasubiri idhini.");

        $this->notifyApprovers($user);

        return redirect()->route('login')->with('info', self::PENDING_MESSAGE);
    }

    // ------------------------------------------------------------------ Public active unit options

    public function dioceses(): JsonResponse
    {
        return response()->json(
            Diocese::query()->active()->orderBy('name')->get(['id', 'code', 'name'])
        );
    }

    public function majimbo(Diocese $diocese): JsonResponse
    {
        return response()->json(
            Jimbo::query()->active()->where('diocese_id', $diocese->id)->orderBy('name')->get(['id', 'code', 'name'])
        );
    }

    public function tawis(Jimbo $jimbo): JsonResponse
    {
        return response()->json(
            Tawi::query()->active()->where('jimbo_id', $jimbo->id)->orderBy('name')->get(['id', 'code', 'name'])
        );
    }

    /** Email the administrators who can act on this request; never block registration on mail. */
    private function notifyApprovers(User $applicant): void
    {
        try {
            $approvers = User::approversFor($applicant);
            if ($approvers->isNotEmpty()) {
                Notification::send($approvers, new AccountAwaitingApprovalNotification($applicant));
            }
        } catch (\Throwable $e) {
            Log::error('Could not notify approvers for user '.$applicant->id.': '.$e->getMessage());
        }
    }

    private function isConfigured(): bool
    {
        return ! empty(config('kmt.google.client_id'))
            && ! empty(config('kmt.google.client_secret'));
    }

    private function redirectUri(): string
    {
        return config('kmt.google.redirect_uri') ?: route('auth.google.callback');
    }
}
