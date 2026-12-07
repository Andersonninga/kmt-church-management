<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\DepartmentLeader;
use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\OrganizationalDepartment;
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

class DepartmentController extends Controller
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', OrganizationalDepartment::class);
        $user = $request->user();

        $base = OrganizationalDepartment::query()->visibleTo($user);

        $counts = [
            'all' => (clone $base)->count(),
            'national' => (clone $base)->where('level', OrganizationalDepartment::LEVEL_NATIONAL)->count(),
            'diocese' => (clone $base)->where('level', OrganizationalDepartment::LEVEL_DIOCESE)->count(),
            'jimbo' => (clone $base)->where('level', OrganizationalDepartment::LEVEL_JIMBO)->count(),
            'tawi' => (clone $base)->where('level', OrganizationalDepartment::LEVEL_TAWI)->count(),
        ];

        $departments = (clone $base)
            ->with('departmentable')
            ->withCount(['projects', 'leaders'])
            ->when(array_key_exists((string) $request->input('level'), OrganizationalDepartment::LEVELS),
                fn (Builder $q) => $q->where('level', $request->input('level')))
            ->when($request->input('status') === 'active', fn (Builder $q) => $q->where('is_active', true))
            ->when($request->input('status') === 'inactive', fn (Builder $q) => $q->where('is_active', false))
            ->search($request->input('q'))
            ->orderByRaw("CASE level WHEN 'national' THEN 1 WHEN 'diocese' THEN 2 WHEN 'jimbo' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('departments.index', [
            'departments' => $departments,
            'counts' => $counts,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', OrganizationalDepartment::class);
        $user = $request->user();
        $allowed = $this->allowedLevels($user);

        $defaultLevel = $request->input('level');
        if (! array_key_exists((string) $defaultLevel, $allowed)) {
            $defaultLevel = array_key_first($allowed);
        }

        return view('departments.create', [
            'department' => new OrganizationalDepartment(['level' => $defaultLevel, 'is_active' => true]),
            'allowedLevels' => $allowed,
            'selected' => $this->preselectedUnits($request, $user),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', OrganizationalDepartment::class);
        $user = $request->user();

        $data = $this->validateDepartment($request, $user);
        $unit = $this->resolveAndAuthorizeUnit($user, $data['level'], $data);

        $department = OrganizationalDepartment::create(Arr::only($data, [
            'level', 'name', 'code', 'leader_name', 'leader_phone', 'leader_email', 'description',
        ]) + [
            'departmentable_type' => $unit?->getMorphClass(),
            'departmentable_id' => $unit?->getKey(),
            'is_active' => $request->boolean('is_active', true),
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);

        $this->audit->log('department.created', $department,
            "Idara \"{$department->name}\" imeongezwa kwenye {$department->levelLabel()}: {$department->unitName()}.",
            [], $department->only(['level', 'departmentable_id', 'name', 'is_active']));

        return redirect()->route('departments.show', $department)
            ->with('success', "Idara \"{$department->name}\" imesajiliwa kikamilifu.");
    }

    public function show(OrganizationalDepartment $department): View
    {
        $this->authorize('view', $department);
        $department->load(['departmentable', 'creator:id,name', 'updater:id,name', 'projects', 'leaders']);

        return view('departments.show', ['department' => $department]);
    }

    public function edit(Request $request, OrganizationalDepartment $department): View
    {
        $this->authorize('update', $department);

        return view('departments.edit', [
            'department' => $department->load('departmentable'),
            'allowedLevels' => $this->allowedLevels($request->user()),
            'selected' => $this->selectedFromDepartment($department),
        ]);
    }

    public function update(Request $request, OrganizationalDepartment $department): RedirectResponse
    {
        $this->authorize('update', $department);
        $user = $request->user();

        $data = $this->validateDepartment($request, $user);
        $unit = $this->resolveAndAuthorizeUnit($user, $data['level'], $data);

        $before = $department->only(['level', 'departmentable_id', 'name', 'code', 'leader_name', 'is_active']);

        $department->fill(Arr::only($data, [
            'level', 'name', 'code', 'leader_name', 'leader_phone', 'leader_email', 'description',
        ]) + [
            'departmentable_type' => $unit?->getMorphClass(),
            'departmentable_id' => $unit?->getKey(),
            'is_active' => $request->boolean('is_active', true),
            'updated_by' => $user->id,
        ])->save();

        $this->audit->log('department.updated', $department,
            "Taarifa za idara \"{$department->name}\" zimesasishwa.",
            $before, $department->only(array_keys($before)));

        return redirect()->route('departments.show', $department)
            ->with('success', 'Taarifa za idara zimehifadhiwa.');
    }

    public function toggleStatus(Request $request, OrganizationalDepartment $department): RedirectResponse
    {
        $this->authorize('update', $department);

        $department->forceFill([
            'is_active' => ! $department->is_active,
            'updated_by' => $request->user()->id,
        ])->save();

        $this->audit->log('department.status_changed', $department,
            "Idara \"{$department->name}\" ".($department->is_active ? 'imewashwa' : 'imezimwa').'.');

        return back()->with('success', $department->is_active ? 'Idara imewashwa.' : 'Idara imezimwa.');
    }

    public function destroy(OrganizationalDepartment $department): RedirectResponse
    {
        $this->authorize('delete', $department);

        $name = $department->name;
        $unitUrl = $department->unitUrl();
        $department->delete();

        $this->audit->log('department.deleted', $department, "Idara \"{$name}\" imeondolewa.");

        return redirect()->to($unitUrl ?? route('departments.index'))
            ->with('success', "Idara \"{$name}\" imeondolewa.");
    }

    public function storeLeader(Request $request, OrganizationalDepartment $department): RedirectResponse
    {
        $this->authorize('update', $department);

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\s\-()]{7,30}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'term_start' => ['nullable', 'date'],
            'term_end' => ['nullable', 'date', 'after_or_equal:term_start'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], ['full_name' => 'jina kamili', 'title' => 'cheo', 'phone' => 'simu', 'email' => 'barua pepe']);

        $leader = $department->leaders()->create($data + [
            'is_active' => true,
            'recorded_by' => $request->user()->id,
        ]);

        $this->audit->log('department.leader_added', $department,
            "Kiongozi {$leader->full_name} ({$leader->title}) ameongezwa kwenye idara \"{$department->name}\".");

        return back()->with('success', "Kiongozi \"{$leader->full_name}\" ameongezwa kwenye idara.");
    }

    public function toggleLeaderStatus(Request $request, OrganizationalDepartment $department, DepartmentLeader $leader): RedirectResponse
    {
        $this->authorize('update', $department);
        abort_unless((int) $leader->department_id === (int) $department->id, 404);

        $leader->forceFill(['is_active' => ! $leader->is_active])->save();

        $this->audit->log('department.leader_status_changed', $department,
            "Kiongozi {$leader->full_name} wa idara \"{$department->name}\" ".($leader->is_active ? 'amewashwa' : 'amesitishwa').'.');

        return back()->with('success', $leader->is_active ? 'Kiongozi wa idara amewashwa.' : 'Kiongozi wa idara amesitishwa.');
    }

    public function destroyLeader(OrganizationalDepartment $department, DepartmentLeader $leader): RedirectResponse
    {
        $this->authorize('update', $department);
        abort_unless((int) $leader->department_id === (int) $department->id, 404);

        $name = $leader->full_name;
        $leader->delete();

        $this->audit->log('department.leader_removed', $department,
            "Kiongozi {$name} ameondolewa kwenye idara \"{$department->name}\".");

        return back()->with('success', "Kiongozi \"{$name}\" ameondolewa.");
    }

    /** @return array<string, string> */
    private function allowedLevels(User $user): array
    {
        return match ($user->role) {
            UserRole::SuperAdmin, UserRole::NationalAdmin => OrganizationalDepartment::LEVELS,
            UserRole::DioceseAdmin => Arr::only(OrganizationalDepartment::LEVELS, [
                OrganizationalDepartment::LEVEL_DIOCESE,
                OrganizationalDepartment::LEVEL_JIMBO,
                OrganizationalDepartment::LEVEL_TAWI,
            ]),
            UserRole::JimboAdmin => Arr::only(OrganizationalDepartment::LEVELS, [
                OrganizationalDepartment::LEVEL_JIMBO,
                OrganizationalDepartment::LEVEL_TAWI,
            ]),
            UserRole::TawiAdmin => Arr::only(OrganizationalDepartment::LEVELS, [
                OrganizationalDepartment::LEVEL_TAWI,
            ]),
        };
    }

    private function validateDepartment(Request $request, User $user): array
    {
        return $request->validate([
            'level' => ['required', Rule::in(array_keys($this->allowedLevels($user)))],
            'diocese_id' => ['nullable', 'integer'],
            'jimbo_id' => ['nullable', 'integer'],
            'tawi_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:150'],
            'code' => ['nullable', 'string', 'max:30'],
            'leader_name' => ['nullable', 'string', 'max:150'],
            'leader_phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\s\-()]{7,30}$/'],
            'leader_email' => ['nullable', 'email', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'level' => 'ngazi',
            'name' => 'jina la idara',
            'leader_name' => 'kiongozi wa idara',
            'leader_phone' => 'simu ya kiongozi',
            'leader_email' => 'barua pepe ya kiongozi',
        ]);
    }

    private function resolveAndAuthorizeUnit(User $user, string $level, array $data): ?Model
    {
        if ($level === OrganizationalDepartment::LEVEL_NATIONAL) {
            Gate::authorize('manageForUnit', [OrganizationalDepartment::class, $level, null]);

            return null;
        }

        $unit = match ($level) {
            OrganizationalDepartment::LEVEL_DIOCESE => Diocese::query()->find($data['diocese_id'] ?? null),
            OrganizationalDepartment::LEVEL_JIMBO => Jimbo::query()->find($data['jimbo_id'] ?? null),
            OrganizationalDepartment::LEVEL_TAWI => Tawi::query()->with('jimbo')->find($data['tawi_id'] ?? null),
            default => null,
        };

        if ($unit === null) {
            throw ValidationException::withMessages(['org_unit' => 'Tafadhali chagua kitengo husika kwa ngazi hii.']);
        }

        if (! Gate::allows('manageForUnit', [OrganizationalDepartment::class, $level, $unit])) {
            abort(403, 'Huna mamlaka ya kusimamia idara za kitengo hiki.');
        }

        return $unit;
    }

    /** @return array{diocese: int|null, jimbo: int|null, tawi: int|null} */
    private function preselectedUnits(Request $request, User $user): array
    {
        $tawi = $request->filled('tawi_id') ? Tawi::query()->with('jimbo')->find($request->integer('tawi_id')) : null;
        $jimbo = $tawi?->jimbo ?? ($request->filled('jimbo_id') ? Jimbo::query()->find($request->integer('jimbo_id')) : null);
        $dioceseId = $jimbo?->diocese_id ?? ($request->filled('diocese_id') ? $request->integer('diocese_id') : $user->diocese_id);

        return ['diocese' => $dioceseId, 'jimbo' => $jimbo?->id ?? $user->jimbo_id, 'tawi' => $tawi?->id ?? $user->tawi_id];
    }

    /** @return array{diocese: int|null, jimbo: int|null, tawi: int|null} */
    private function selectedFromDepartment(OrganizationalDepartment $department): array
    {
        $unit = $department->departmentable;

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
