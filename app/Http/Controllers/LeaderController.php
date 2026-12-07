<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\OrganizationalLeader;
use App\Models\Tawi;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LeaderController extends Controller
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', OrganizationalLeader::class);
        $user = $request->user();

        $base = OrganizationalLeader::query()->visibleTo($user);

        $counts = [
            'all' => (clone $base)->count(),
            'national' => (clone $base)->where('level', OrganizationalLeader::LEVEL_NATIONAL)->count(),
            'diocese' => (clone $base)->where('level', OrganizationalLeader::LEVEL_DIOCESE)->count(),
            'jimbo' => (clone $base)->where('level', OrganizationalLeader::LEVEL_JIMBO)->count(),
            'tawi' => (clone $base)->where('level', OrganizationalLeader::LEVEL_TAWI)->count(),
        ];

        $leaders = (clone $base)
            ->with('leaderable')
            ->when(array_key_exists((string) $request->input('level'), OrganizationalLeader::LEVELS),
                fn (Builder $q) => $q->where('level', $request->input('level')))
            ->when($request->input('status') === 'active', fn (Builder $q) => $q->where('is_active', true))
            ->when($request->input('status') === 'inactive', fn (Builder $q) => $q->where('is_active', false))
            ->search($request->input('q'))
            ->orderByRaw("CASE level WHEN 'national' THEN 1 WHEN 'diocese' THEN 2 WHEN 'jimbo' THEN 3 ELSE 4 END")
            ->orderByDesc('is_active')
            ->orderBy('full_name')
            ->paginate(25)
            ->withQueryString();

        return view('leaders.index', [
            'leaders' => $leaders,
            'counts' => $counts,
            'allowedLevels' => $this->allowedLevels($user),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', OrganizationalLeader::class);
        $user = $request->user();
        $allowed = $this->allowedLevels($user);

        $defaultLevel = $request->input('level');
        if (! array_key_exists((string) $defaultLevel, $allowed)) {
            $defaultLevel = array_key_first($allowed);
        }

        $selected = $this->preselectedUnits($request, $user);

        return view('leaders.create', [
            'leader' => new OrganizationalLeader(['level' => $defaultLevel, 'is_active' => true]),
            'allowedLevels' => $allowed,
            'selected' => $selected,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', OrganizationalLeader::class);
        $user = $request->user();

        $data = $this->validateLeader($request, $user);
        $unit = $this->resolveAndAuthorizeUnit($user, $data['level'], $data);

        $leader = OrganizationalLeader::create(Arr::only($data, [
            'level', 'full_name', 'title', 'department', 'gender',
            'phone', 'email', 'term_start', 'term_end', 'notes',
        ]) + [
            'leaderable_type' => $unit?->getMorphClass(),
            'leaderable_id' => $unit?->getKey(),
            'is_active' => $request->boolean('is_active', true),
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);

        $this->audit->log('leader.created', $leader,
            "Kiongozi {$leader->full_name} ({$leader->title}) ameongezwa kwenye {$leader->levelLabel()}: {$leader->unitName()}.",
            [], $leader->only(['level', 'leaderable_id', 'full_name', 'title', 'is_active']));

        return redirect()->route('leaders.show', $leader)
            ->with('success', "Kiongozi \"{$leader->full_name}\" ameongezwa kikamilifu.");
    }

    public function show(OrganizationalLeader $leader): View
    {
        $this->authorize('view', $leader);
        $leader->load(['leaderable', 'creator:id,name', 'updater:id,name']);

        return view('leaders.show', ['leader' => $leader]);
    }

    public function edit(Request $request, OrganizationalLeader $leader): View
    {
        $this->authorize('update', $leader);
        $user = $request->user();

        return view('leaders.edit', [
            'leader' => $leader->load('leaderable'),
            'allowedLevels' => $this->allowedLevels($user),
            'selected' => $this->selectedFromLeader($leader),
        ]);
    }

    public function update(Request $request, OrganizationalLeader $leader): RedirectResponse
    {
        $this->authorize('update', $leader);
        $user = $request->user();

        $data = $this->validateLeader($request, $user);
        $unit = $this->resolveAndAuthorizeUnit($user, $data['level'], $data);

        $before = $leader->only(['level', 'leaderable_type', 'leaderable_id', 'full_name', 'title', 'department', 'phone', 'email', 'is_active']);

        $leader->fill(Arr::only($data, [
            'level', 'full_name', 'title', 'department', 'gender',
            'phone', 'email', 'term_start', 'term_end', 'notes',
        ]) + [
            'leaderable_type' => $unit?->getMorphClass(),
            'leaderable_id' => $unit?->getKey(),
            'is_active' => $request->boolean('is_active', true),
            'updated_by' => $user->id,
        ])->save();

        $after = $leader->only(array_keys($before));
        $this->audit->log('leader.updated', $leader,
            "Taarifa za kiongozi {$leader->full_name} ({$leader->title}) zimesasishwa.",
            $before, $after);

        return redirect()->route('leaders.show', $leader)
            ->with('success', 'Taarifa za kiongozi zimehifadhiwa.');
    }

    public function toggleStatus(Request $request, OrganizationalLeader $leader): RedirectResponse
    {
        $this->authorize('update', $leader);

        $leader->forceFill([
            'is_active' => ! $leader->is_active,
            'updated_by' => $request->user()->id,
        ])->save();

        $verb = $leader->is_active ? 'amewashwa (active)' : 'amesitishwa (inactive)';
        $this->audit->log('leader.status_changed', $leader,
            "Kiongozi {$leader->full_name} {$verb}.");

        return back()->with('success', $leader->is_active ? 'Kiongozi amewashwa.' : 'Kiongozi amesitishwa.');
    }

    public function destroy(OrganizationalLeader $leader): RedirectResponse
    {
        $this->authorize('delete', $leader);

        $name = $leader->full_name;
        $unitUrl = $leader->unitUrl();
        $leader->delete();

        $this->audit->log('leader.deleted', $leader, "Kiongozi {$name} ameondolewa kwenye orodha.");

        return redirect()->to($unitUrl ?? route('leaders.index'))
            ->with('success', "Kiongozi \"{$name}\" ameondolewa.");
    }

    /** @return array<string, string> */
    private function allowedLevels(User $user): array
    {
        return match ($user->role) {
            UserRole::SuperAdmin, UserRole::NationalAdmin => OrganizationalLeader::LEVELS,
            UserRole::DioceseAdmin => Arr::only(OrganizationalLeader::LEVELS, [
                OrganizationalLeader::LEVEL_DIOCESE,
                OrganizationalLeader::LEVEL_JIMBO,
                OrganizationalLeader::LEVEL_TAWI,
            ]),
            UserRole::JimboAdmin => Arr::only(OrganizationalLeader::LEVELS, [
                OrganizationalLeader::LEVEL_JIMBO,
                OrganizationalLeader::LEVEL_TAWI,
            ]),
            UserRole::TawiAdmin => Arr::only(OrganizationalLeader::LEVELS, [
                OrganizationalLeader::LEVEL_TAWI,
            ]),
        };
    }

    private function validateLeader(Request $request, User $user): array
    {
        $allowed = array_keys($this->allowedLevels($user));

        return $request->validate([
            'level' => ['required', Rule::in($allowed)],
            'diocese_id' => ['nullable', 'integer'],
            'jimbo_id' => ['nullable', 'integer'],
            'tawi_id' => ['nullable', 'integer'],
            'full_name' => ['required', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:120'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\s\-()]{7,30}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'term_start' => ['nullable', 'date'],
            'term_end' => ['nullable', 'date', 'after_or_equal:term_start'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'level' => 'ngazi ya uongozi',
            'full_name' => 'jina kamili',
            'title' => 'cheo',
            'department' => 'idara / kamati',
            'phone' => 'simu',
            'email' => 'barua pepe',
            'term_start' => 'tarehe ya kuanza',
            'term_end' => 'tarehe ya kumaliza',
            'notes' => 'maelezo',
        ]);
    }

    private function resolveAndAuthorizeUnit(User $user, string $level, array $data): ?Model
    {
        if ($level === OrganizationalLeader::LEVEL_NATIONAL) {
            Gate::authorize('manageForUnit', [OrganizationalLeader::class, $level, null]);

            return null;
        }

        $unit = match ($level) {
            OrganizationalLeader::LEVEL_DIOCESE => Diocese::query()->find($data['diocese_id'] ?? null),
            OrganizationalLeader::LEVEL_JIMBO => Jimbo::query()->find($data['jimbo_id'] ?? null),
            OrganizationalLeader::LEVEL_TAWI => Tawi::query()->with('jimbo')->find($data['tawi_id'] ?? null),
            default => null,
        };

        if ($unit === null) {
            throw ValidationException::withMessages(['org_unit' => 'Tafadhali chagua kitengo husika kwa ngazi hii.']);
        }

        if (! Gate::allows('manageForUnit', [OrganizationalLeader::class, $level, $unit])) {
            abort(403, 'Huna mamlaka ya kusimamia viongozi wa kitengo hiki.');
        }

        return $unit;
    }

    /** @return array{diocese: int|null, jimbo: int|null, tawi: int|null} */
    private function preselectedUnits(Request $request, User $user): array
    {
        $tawi = $request->filled('tawi_id') ? Tawi::query()->with('jimbo')->find($request->integer('tawi_id')) : null;
        $jimbo = $tawi?->jimbo ?? ($request->filled('jimbo_id') ? Jimbo::query()->find($request->integer('jimbo_id')) : null);
        $dioceseId = $jimbo?->diocese_id ?? ($request->filled('diocese_id') ? $request->integer('diocese_id') : $user->diocese_id);

        return [
            'diocese' => $dioceseId,
            'jimbo' => $jimbo?->id ?? $user->jimbo_id,
            'tawi' => $tawi?->id ?? $user->tawi_id,
        ];
    }

    /** @return array{diocese: int|null, jimbo: int|null, tawi: int|null} */
    private function selectedFromLeader(OrganizationalLeader $leader): array
    {
        $unit = $leader->leaderable;

        if ($unit instanceof Diocese) {
            return ['diocese' => $unit->id, 'jimbo' => null, 'tawi' => null];
        }
        if ($unit instanceof Jimbo) {
            return ['diocese' => $unit->diocese_id, 'jimbo' => $unit->id, 'tawi' => null];
        }
        if ($unit instanceof Tawi) {
            $unit->loadMissing('jimbo');

            return ['diocese' => $unit->jimbo?->diocese_id, 'jimbo' => $unit->jimbo_id, 'tawi' => $unit->id];
        }

        return ['diocese' => null, 'jimbo' => null, 'tawi' => null];
    }
}
