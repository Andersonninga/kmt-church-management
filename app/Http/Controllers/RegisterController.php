<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\Tawi;
use App\Models\User;
use App\Models\WhatsappOtp;
use App\Services\AuditLogger;
use App\Services\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public const SELF_ROLES = [
        UserRole::DioceseAdmin,
        UserRole::JimboAdmin,
        UserRole::TawiAdmin,
    ];

    public function __construct(
        private readonly WhatsAppService $whatsapp,
        private readonly AuditLogger $audit,
    ) {
    }

    public function showRegister(): View
    {
        return view('auth.register', ['roles' => self::SELF_ROLES]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'min:9', 'max:30', 'regex:/^[0-9+\s\-()]{9,30}$/'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'role' => ['required', Rule::in(array_map(fn (UserRole $r) => $r->value, self::SELF_ROLES))],
            'diocese_id' => ['nullable', 'integer'],
            'jimbo_id' => ['nullable', 'integer'],
            'tawi_id' => ['nullable', 'integer'],
        ], [], [
            'name' => 'jina kamili',
            'email' => 'barua pepe',
            'phone' => 'namba ya WhatsApp',
            'password' => 'nenosiri',
            'role' => 'ngazi ya usimamizi',
        ]);

        $role = UserRole::from($data['role']);
        $unit = match ($role) {
            UserRole::DioceseAdmin => Diocese::query()->active()->find($data['diocese_id'] ?? null),
            UserRole::JimboAdmin => Jimbo::query()->active()->find($data['jimbo_id'] ?? null),
            UserRole::TawiAdmin => Tawi::query()->active()->find($data['tawi_id'] ?? null),
            default => null,
        };

        if ($unit === null) {
            throw ValidationException::withMessages(['org_unit' => 'Tafadhali chagua kitengo halali (Dayosisi, Jimbo au Tawi) unachosimamia.']);
        }

        $normalizedPhone = WhatsAppService::normalizePhone($data['phone']);
        if (strlen($normalizedPhone) < 10) {
            throw ValidationException::withMessages(['phone' => 'Weka namba sahihi ya WhatsApp (mf. 0712345678 au +255712345678).']);
        }

        $user = DB::transaction(function () use ($data, $role, $unit, $normalizedPhone) {
            $assignment = ['diocese_id' => null, 'jimbo_id' => null, 'tawi_id' => null];
            $assignment[$role->unitColumn()] = $unit->getKey();

            return User::create([
                'name' => $data['name'],
                'email' => strtolower(trim($data['email'])),
                'phone' => $normalizedPhone,
                'password' => $data['password'],
                'role' => $role,
                'is_active' => false, // activated only after WhatsApp OTP verification
            ] + $assignment);
        });

        $request->session()->put('pending_verify_user_id', $user->id);

        return $this->issueAndSendOtp($user, $request);
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('register')->with('info', 'Tafadhali jaza fomu ya kujisajili kwanza.');
        }

        return view('auth.verify-whatsapp', [
            'user' => $user,
            'maskedPhone' => '+'.substr($user->phone, 0, 5).'****'.substr($user->phone, -3),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('register');
        }

        $data = $request->validate(['code' => ['required', 'digits:6']], [], ['code' => 'kodi ya uthibitisho']);

        $otp = WhatsappOtp::query()
            ->where('user_id', $user->id)
            ->whereNull('verified_at')
            ->latest('id')
            ->first();

        if (! $otp || $otp->isExpired()) {
            throw ValidationException::withMessages(['code' => 'Kodi imeisha muda wake. Bonyeza "Tuma Kodi Tena".']);
        }

        if ($otp->attempts >= 5) {
            throw ValidationException::withMessages(['code' => 'Umejaribu mara nyingi mno. Omba kodi mpya kwa kubonyeza "Tuma Kodi Tena".']);
        }

        if (! Hash::check($data['code'], $otp->code_hash)) {
            $otp->increment('attempts');
            throw ValidationException::withMessages(['code' => 'Kodi uliyoweka si sahihi.']);
        }

        DB::transaction(function () use ($otp, $user) {
            $otp->forceFill(['verified_at' => now()])->save();
            $user->forceFill([
                'is_active' => true,
                'phone_verified_at' => now(),
                'last_login_at' => now(),
            ])->save();
        });

        $request->session()->forget('pending_verify_user_id');
        Auth::login($user);
        $request->session()->regenerate();

        $this->audit->log('auth.registered_whatsapp', $user,
            "{$user->name} amejisajili na kuthibitisha WhatsApp (+{$user->phone}) kwenye {$user->assignmentLabel()}.");

        return redirect()->route('dashboard')
            ->with('success', 'Akaunti yako imethibitishwa kikamilifu kupitia WhatsApp! Karibu KMT.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('register');
        }

        return $this->issueAndSendOtp($user, $request);
    }

    // ------------------------------------------------------------------ Public active unit options for /register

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

    private function issueAndSendOtp(User $user, Request $request): RedirectResponse
    {
        $plainCode = (string) random_int(100000, 999999);

        WhatsappOtp::create([
            'user_id' => $user->id,
            'phone' => $user->phone,
            'code_hash' => Hash::make($plainCode),
            'expires_at' => now()->addMinutes(10),
        ]);

        $result = $this->whatsapp->sendOtp($user->phone, $plainCode);

        $redirect = redirect()->route('verify.whatsapp.show');

        if ($result['sent']) {
            return $redirect->with('success', 'Kodi ya uthibitisho ya tarakimu 6 imetumwa kwenye WhatsApp yako (+'.$user->phone.').');
        }

        if ($result['fallback_code'] !== null) {
            return $redirect->with('info', 'Meta WhatsApp API haijaunganishwa bado (weka WHATSAPP_TOKEN na WHATSAPP_PHONE_NUMBER_ID kwenye Railway). Kodi yako ya majaribio ni: '.$result['fallback_code']);
        }

        return $redirect->with('error', 'Imeshindikana kutuma ujumbe wa WhatsApp: '.($result['error'] ?? 'Hitilafu ya mtandao.'));
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('pending_verify_user_id');
        if (! $id) {
            return null;
        }

        $user = User::query()->find($id);

        return ($user && ! $user->is_active) ? $user : null;
    }
}
