<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\Tawi;
use App\Models\User;
use App\Notifications\AccountApprovalDecisionNotification;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password as PasswordFacade;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * User accounts & organizational assignment. Every assignment is validated
 * against the acting user's own administrative scope on the backend.
 */
class UserController extends Controller
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->visibleInUsersList($request->user())
            ->with(['diocese:id,name', 'jimbo:id,name', 'tawi:id,name', 'statusChangedBy:id,name'])
            ->when($request->filled('q'), function (Builder $q) use ($request) {
                $like = '%'.$request->input('q').'%';
                $q->where(fn (Builder $w) => $w->where('name', 'like', $like)->orWhere('title', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when($request->filled('role'), fn (Builder $q) => $q->where('role', $request->input('role')))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            // The layout composer runs too late for the child section to see it.
            'pendingApprovalCount' => User::query()->manageableBy($request->user())->awaitingApproval()->count(),
        ]);
    }

    /** Self-registrations waiting for a decision from this administrator. */
    public function pending(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $pending = User::query()
            ->manageableBy($request->user())
            ->awaitingApproval()
            ->with(['diocese:id,name', 'jimbo:id,name', 'tawi:id,name'])
            ->orderBy('created_at')
            ->paginate(25);

        return view('users.pending', ['pending' => $pending]);
    }

    public function approve(Request $request, User $user): RedirectResponse
    {
        $this->authorize('approve', $user);

        $user->forceFill([
            'approval_status' => ApprovalStatus::Approved,
            'approval_decided_at' => now(),
            'approval_decided_by' => $request->user()->id,
            'approval_note' => null,
            'is_active' => true,
        ])->save();

        $this->audit->log('user.approved', $user,
            "Akaunti ya {$user->name} ({$user->role->label()} — {$user->assignmentLabel()}) imeidhinishwa na {$request->user()->name}.");

        $this->notifyApplicant($user, true, null);

        return back()->with('success', "Akaunti ya {$user->name} imeidhinishwa. Sasa anaweza kuingia.");
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        $this->authorize('approve', $user);

        $data = $request->validate([
            'approval_note' => ['nullable', 'string', 'max:500'],
        ], [], ['approval_note' => 'sababu']);

        $user->forceFill([
            'approval_status' => ApprovalStatus::Rejected,
            'approval_decided_at' => now(),
            'approval_decided_by' => $request->user()->id,
            'approval_note' => $data['approval_note'] ?? null,
            'is_active' => false,
        ])->save();

        $this->audit->log('user.rejected', $user,
            "Ombi la akaunti la {$user->name} ({$user->email}) limekataliwa na {$request->user()->name}.");

        $this->notifyApplicant($user, false, $data['approval_note'] ?? null);

        return back()->with('success', "Ombi la {$user->name} limekataliwa.");
    }

    /** Mail failures must never undo a decision that is already saved. */
    private function notifyApplicant(User $user, bool $approved, ?string $note): void
    {
        try {
            $user->notify(new AccountApprovalDecisionNotification($approved, $note));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function create(Request $request): View
    {
        $this->authorize('create', User::class);
        $actor = $request->user();
        $roles = $actor->assignableRoles();

        $requestedRole = UserRole::tryFrom((string) $request->input('role'));
        $defaultRole = ($requestedRole && in_array($requestedRole, $roles, true)) ? $requestedRole : null;

        $tawi = $request->filled('tawi_id') ? Tawi::query()->with('jimbo')->find($request->integer('tawi_id')) : null;
        $jimbo = $tawi?->jimbo ?? ($request->filled('jimbo_id') ? Jimbo::query()->find($request->integer('jimbo_id')) : null);
        $dioceseId = $jimbo?->diocese_id ?? ($request->filled('diocese_id') ? $request->integer('diocese_id') : null);

        return view('users.create', [
            'user' => new User(['is_active' => true, 'role' => $defaultRole]),
            'roles' => $roles,
            'selected' => [
                'diocese' => $dioceseId,
                'jimbo' => $jimbo?->id,
                'tawi' => $tawi?->id,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);
        $actor = $request->user();

        $data = $request->validate($this->rules($actor) + [
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $assignment = $this->resolveAssignment($actor, $data);

        $user = User::create(Arr::only($data, ['name', 'title', 'email', 'phone', 'password']) + $assignment + [
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->audit->log('user.created', $user, "Mtumiaji {$user->name} ameundwa ({$user->role->label()} — {$user->assignmentLabel()}).",
            [], Arr::except($user->only(['name', 'title', 'email', 'role', 'diocese_id', 'jimbo_id', 'tawi_id', 'is_active']), []));

        return redirect()->route('users.index')->with('success', "Mtumiaji {$user->name} ameundwa.");
    }

    public function edit(Request $request, User $user): View
    {
        $this->authorize('update', $user);

        $tawi = $user->tawi?->loadMissing('jimbo');
        $jimbo = $user->jimbo ?? $tawi?->jimbo;

        return view('users.edit', [
            'user' => $user,
            'roles' => $request->user()->assignableRoles(),
            'selected' => [
                'diocese' => $user->diocese_id ?? $jimbo?->diocese_id,
                'jimbo' => $jimbo?->id,
                'tawi' => $tawi?->id,
            ],
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);
        $actor = $request->user();

        $data = $request->validate($this->rules($actor) + [
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'deactivation_reason' => ['nullable', 'string', 'max:500'],
        ], [], [
            'deactivation_reason' => 'sababu ya kuzima akaunti',
        ]);

        $assignment = $this->resolveAssignment($actor, $data);
        $before = $user->only(['name', 'title', 'email', 'phone', 'role', 'diocese_id', 'jimbo_id', 'tawi_id', 'is_active', 'deactivation_reason']);

        $newActive = $request->boolean('is_active');
        $wasActive = (bool) $user->is_active;

        if ($wasActive && ! $newActive) {
            $reason = trim((string) ($data['deactivation_reason'] ?? ''));
            if (mb_strlen($reason) < 5) {
                throw ValidationException::withMessages([
                    'deactivation_reason' => 'Tafadhali andika sababu ya kuzima akaunti hii (angalau herufi 5).',
                ]);
            }
            $user->deactivation_reason = $reason;
            $user->status_changed_at = now();
            $user->status_changed_by = $actor->id;
        } elseif (! $wasActive && $newActive) {
            $user->deactivation_reason = null;
            $user->status_changed_at = now();
            $user->status_changed_by = $actor->id;
        }

        $user->fill(Arr::only($data, ['name', 'title', 'email', 'phone']) + $assignment + [
            'is_active' => $newActive,
        ]);
        $user->save();

        if (! $newActive) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $after = $user->only(array_keys($before));
        $this->audit->log('user.updated', $user, "Taarifa/mamlaka ya mtumiaji {$user->name} zimebadilishwa.",
            $this->normalize($before), $this->normalize($after));

        return redirect()->route('users.index')->with('success', "Taarifa za {$user->name} zimehifadhiwa.");
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $this->authorize('toggleStatus', $user);
        $actor = $request->user();

        if ($user->is_active) {
            $data = $request->validate([
                'deactivation_reason' => ['required', 'string', 'min:5', 'max:500'],
            ], [], [
                'deactivation_reason' => 'sababu ya kuzima akaunti',
            ]);

            $reason = trim($data['deactivation_reason']);
            $user->forceFill([
                'is_active' => false,
                'deactivation_reason' => $reason,
                'status_changed_at' => now(),
                'status_changed_by' => $actor->id,
            ])->save();

            DB::table('sessions')->where('user_id', $user->id)->delete();

            $this->audit->log(
                'user.deactivated',
                $user,
                "Akaunti ya {$user->name} ({$user->email}) imezimwa na {$actor->name}. Sababu: {$reason}",
                ['is_active' => true],
                ['is_active' => false, 'deactivation_reason' => $reason]
            );

            return back()->with('success', "Akaunti ya {$user->name} imezimwa. Sababu imehifadhiwa kwenye kumbukumbu.");
        }

        $user->forceFill([
            'is_active' => true,
            'deactivation_reason' => null,
            'status_changed_at' => now(),
            'status_changed_by' => $actor->id,
        ])->save();

        $this->audit->log(
            'user.activated',
            $user,
            "Akaunti ya {$user->name} ({$user->email}) imewashwa tena na {$actor->name}.",
            ['is_active' => false],
            ['is_active' => true]
        );

        return back()->with('success', "Akaunti ya {$user->name} imewashwa tena.");
    }

    public function sendPasswordReset(Request $request, User $user): RedirectResponse
    {
        $this->authorize('sendPasswordReset', $user);

        try {
            $status = PasswordFacade::sendResetLink(['email' => $user->email]);
        } catch (\Throwable $e) {
            $logLine = sprintf('Admin password reset email failed (%s): %s', get_class($e), $e->getMessage());
            Log::error($logLine);
            try {
                Log::channel('stderr')->error($logLine);
            } catch (\Throwable) {
            }

            return back()->with('error', PasswordResetController::describeMailError($e));
        }

        if ($status === PasswordFacade::RESET_LINK_SENT) {
            $this->audit->log(
                'user.password_reset_sent',
                $user,
                "{$request->user()->name} ametuma link ya kurejesha nenosiri kwenda {$user->email}."
            );

            return back()->with('success', "Link ya kurejesha nenosiri imetumwa kwenye barua pepe ya {$user->name} ({$user->email}).");
        }

        if ($status === PasswordFacade::RESET_THROTTLED) {
            return back()->with('error', 'Link ilishatumwa hivi karibuni. Subiri dakika moja kabla ya kutuma tena.');
        }

        return back()->with('error', 'Imeshindikana kutuma link ya kurejesha nenosiri.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $before = $user->only(['id', 'name', 'title', 'email', 'role', 'diocese_id', 'jimbo_id', 'tawi_id', 'is_active']);

        DB::transaction(function () use ($user, $before, $request): void {
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->delete();

            $this->audit->log(
                'user.deleted',
                null,
                "Akaunti ya {$before['name']} ({$before['email']}) imefutwa na {$request->user()->name}.",
                $this->normalize($before),
                []
            );
        });

        return redirect()->route('users.index')
            ->with('success', "Akaunti ya {$before['name']} ({$before['email']}) imefutwa.");
    }

    private function rules(User $actor): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'title' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(array_map(fn (UserRole $r) => $r->value, $actor->assignableRoles()))],
            'diocese_id' => ['nullable', 'integer'],
            'jimbo_id' => ['nullable', 'integer'],
            'tawi_id' => ['nullable', 'integer'],
        ];
    }

    /** @return array{role: UserRole, diocese_id: int|null, jimbo_id: int|null, tawi_id: int|null} */
    private function resolveAssignment(User $actor, array $data): array
    {
        $role = UserRole::from($data['role']);

        /** @var Model|null $unit */
        $unit = match ($role) {
            UserRole::DioceseAdmin => Diocese::query()->find($data['diocese_id'] ?? null),
            UserRole::JimboAdmin => Jimbo::query()->find($data['jimbo_id'] ?? null),
            UserRole::TawiAdmin => Tawi::query()->with('jimbo')->find($data['tawi_id'] ?? null),
            default => null,
        };

        if ($role->requiresUnit() && $unit === null) {
            throw ValidationException::withMessages(['org_unit' => 'Chagua kitengo ('.$role->label().') ambacho mtumiaji huyu atakisimamia.']);
        }

        if (! $actor->canAssign($role, $unit)) {
            throw ValidationException::withMessages(['org_unit' => 'Huna mamlaka ya kumpa mtumiaji jukumu hili kwenye kitengo hicho.']);
        }

        $assignment = ['role' => $role, 'diocese_id' => null, 'jimbo_id' => null, 'tawi_id' => null];
        if ($unit !== null) {
            $assignment[$role->unitColumn()] = $unit->getKey();
        }

        return $assignment;
    }

    private function normalize(array $values): array
    {
        return array_map(fn ($v) => $v instanceof UserRole ? $v->value : $v, $values);
    }
}
