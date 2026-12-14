<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\Tawi;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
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
            ->manageableBy($request->user())
            ->with(['diocese:id,name', 'jimbo:id,name', 'tawi:id,name'])
            ->when($request->filled('q'), function (Builder $q) use ($request) {
                $like = '%'.$request->input('q').'%';
                $q->where(fn (Builder $w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when($request->filled('role'), fn (Builder $q) => $q->where('role', $request->input('role')))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('users.index', ['users' => $users]);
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

        $user = User::create(Arr::only($data, ['name', 'email', 'phone', 'password']) + $assignment + [
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->audit->log('user.created', $user, "Mtumiaji {$user->name} ameundwa ({$user->role->label()} — {$user->assignmentLabel()}).",
            [], Arr::except($user->only(['name', 'email', 'role', 'diocese_id', 'jimbo_id', 'tawi_id', 'is_active']), []));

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
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $assignment = $this->resolveAssignment($actor, $data);
        $before = $user->only(['name', 'email', 'phone', 'role', 'diocese_id', 'jimbo_id', 'tawi_id', 'is_active']);

        $user->fill(Arr::only($data, ['name', 'email', 'phone']) + $assignment + [
            'is_active' => $request->boolean('is_active'),
        ]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
            $user->has_custom_password = true;
        }
        $user->save();

        $after = $user->only(array_keys($before));
        $this->audit->log('user.updated', $user, "Taarifa/mamlaka ya mtumiaji {$user->name} zimebadilishwa.",
            $this->normalize($before), $this->normalize($after) + (! empty($data['password']) ? ['password_changed' => true] : []));

        return redirect()->route('users.index')->with('success', "Taarifa za {$user->name} zimehifadhiwa.");
    }

    private function rules(User $actor): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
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
