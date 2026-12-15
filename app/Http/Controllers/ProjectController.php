<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\OrganizationalDepartment;
use App\Models\OrganizationalProject;
use App\Models\ProjectActivity;
use App\Models\ProjectRevenue;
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

class ProjectController extends Controller
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', OrganizationalProject::class);
        $user = $request->user();

        $base = OrganizationalProject::query()->visibleTo($user);

        $counts = [
            'all' => (clone $base)->count(),
            'national' => (clone $base)->where('level', OrganizationalProject::LEVEL_NATIONAL)->count(),
            'diocese' => (clone $base)->where('level', OrganizationalProject::LEVEL_DIOCESE)->count(),
            'jimbo' => (clone $base)->where('level', OrganizationalProject::LEVEL_JIMBO)->count(),
            'tawi' => (clone $base)->where('level', OrganizationalProject::LEVEL_TAWI)->count(),
        ];

        $projects = (clone $base)
            ->with(['projectable', 'department:id,name'])
            ->withCount('activities')
            ->withSum('revenues', 'amount')
            ->when(array_key_exists((string) $request->input('level'), OrganizationalProject::LEVELS),
                fn (Builder $q) => $q->where('level', $request->input('level')))
            ->when(array_key_exists((string) $request->input('status'), OrganizationalProject::STATUSES),
                fn (Builder $q) => $q->where('status', $request->input('status')))
            ->search($request->input('q'))
            ->orderByRaw("CASE level WHEN 'national' THEN 1 WHEN 'diocese' THEN 2 WHEN 'jimbo' THEN 3 ELSE 4 END")
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $totalRevenue = (float) ProjectRevenue::query()
            ->whereIn('project_id', (clone $base)->select('id'))
            ->sum('amount');

        return view('projects.index', [
            'projects' => $projects,
            'counts' => $counts,
            'totalRevenue' => $totalRevenue,
            'canCreate' => $this->allowedLevels($user) !== [],
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', OrganizationalProject::class);
        $user = $request->user();
        $allowed = $this->allowedLevels($user);

        $defaultLevel = $request->input('level');
        if (! array_key_exists((string) $defaultLevel, $allowed)) {
            $defaultLevel = array_key_first($allowed);
        }

        return view('projects.create', [
            'project' => new OrganizationalProject(['level' => $defaultLevel, 'status' => 'active', 'budget' => 0]),
            'allowedLevels' => $allowed,
            'selected' => $this->preselectedUnits($user),
            'departments' => $this->departmentsForUnit($user),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', OrganizationalProject::class);
        $user = $request->user();

        $data = $this->validateProject($request, $user);
        $unit = $this->resolveAndAuthorizeUnit($user, $data['level'], $data);
        $this->ensureDepartmentMatchesUnit($data['department_id'] ?? null, $data['level'], $unit);

        $project = OrganizationalProject::create(Arr::only($data, [
            'level', 'department_id', 'name', 'code', 'category', 'description',
            'start_date', 'end_date', 'budget', 'status', 'manager_name', 'manager_phone',
        ]) + [
            'projectable_type' => $unit?->getMorphClass(),
            'projectable_id' => $unit?->getKey(),
            'budget' => $data['budget'] ?? 0,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);

        $this->audit->log('project.created', $project,
            "Mradi \"{$project->name}\" umesajiliwa kwenye {$project->levelLabel()}: {$project->unitName()}.",
            [], $project->only(['level', 'projectable_id', 'name', 'status', 'budget']));

        return redirect()->route('projects.show', $project)
            ->with('success', "Mradi \"{$project->name}\" umesajiliwa kikamilifu.");
    }

    public function show(OrganizationalProject $project): View
    {
        $this->authorize('view', $project);
        $project->load([
            'projectable', 'department:id,name', 'creator:id,name', 'updater:id,name',
            'activities.recorder:id,name', 'revenues.recorder:id,name',
        ]);

        return view('projects.show', [
            'project' => $project,
            'totalRevenue' => (float) $project->revenues->sum('amount'),
        ]);
    }

    public function edit(Request $request, OrganizationalProject $project): View
    {
        $this->authorize('update', $project);
        $user = $request->user();

        return view('projects.edit', [
            'project' => $project->load('projectable'),
            'allowedLevels' => $this->allowedLevels($user),
            'selected' => $this->selectedFromProject($project),
            'departments' => $this->departmentsForUnit($user, $project),
        ]);
    }

    public function update(Request $request, OrganizationalProject $project): RedirectResponse
    {
        $this->authorize('update', $project);
        $user = $request->user();

        $data = $this->validateProject($request, $user);
        $unit = $this->resolveAndAuthorizeUnit($user, $data['level'], $data);
        $this->ensureDepartmentMatchesUnit($data['department_id'] ?? null, $data['level'], $unit);

        $before = $project->only(['name', 'category', 'status', 'budget', 'department_id']);

        $project->fill(Arr::only($data, [
            'level', 'department_id', 'name', 'code', 'category', 'description',
            'start_date', 'end_date', 'budget', 'status', 'manager_name', 'manager_phone',
        ]) + [
            'projectable_type' => $unit?->getMorphClass(),
            'projectable_id' => $unit?->getKey(),
            'budget' => $data['budget'] ?? 0,
            'updated_by' => $user->id,
        ])->save();

        $this->audit->log('project.updated', $project,
            "Taarifa za mradi \"{$project->name}\" zimesasishwa.",
            $before, $project->only(array_keys($before)));

        return redirect()->route('projects.show', $project)
            ->with('success', 'Taarifa za mradi zimehifadhiwa.');
    }

    public function destroy(OrganizationalProject $project): RedirectResponse
    {
        $this->authorize('delete', $project);

        $name = $project->name;
        $unitUrl = $project->unitUrl();
        $project->delete();

        $this->audit->log('project.deleted', $project, "Mradi \"{$name}\" umeondolewa.");

        return redirect()->to($unitUrl ?? route('projects.index'))
            ->with('success', "Mradi \"{$name}\" umeondolewa.");
    }

    public function storeActivity(Request $request, OrganizationalProject $project): RedirectResponse
    {
        $this->authorize('manageEntries', $project);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'activity_date' => ['required', 'date'],
            'status' => ['required', Rule::in(array_keys(ProjectActivity::STATUSES))],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [], ['title' => 'shughuli', 'activity_date' => 'tarehe']);

        $activity = $project->activities()->create($data + ['recorded_by' => $request->user()->id]);

        $this->audit->log('project.activity_recorded', $project,
            "Shughuli \"{$activity->title}\" imeongezwa kwenye mradi \"{$project->name}\".");

        return back()->with('success', 'Shughuli ya mradi imerekodiwa.');
    }

    public function storeRevenue(Request $request, OrganizationalProject $project): RedirectResponse
    {
        $this->authorize('manageEntries', $project);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999999'],
            'received_date' => ['required', 'date', 'before_or_equal:today'],
            'source' => ['required', 'string', 'max:150'],
            'reference' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], ['amount' => 'kiasi', 'received_date' => 'tarehe', 'source' => 'chanzo cha mapato']);

        $revenue = $project->revenues()->create($data + ['recorded_by' => $request->user()->id]);

        $this->audit->log('project.revenue_recorded', $project,
            "Mapato ya TZS ".number_format((float) $revenue->amount, 2)." yamerekodiwa kwenye mradi \"{$project->name}\".");

        return back()->with('success', 'Mapato ya mradi yamerekodiwa.');
    }

    /**
     * Each sector creates/edits ONLY its own projects.
     * KMT Baraza Kuu edits only 'national' projects (read-only for all others).
     *
     * @return array<string, string>
     */
    private function allowedLevels(User $user): array
    {
        return match ($user->role) {
            UserRole::SuperAdmin, UserRole::NationalAdmin => [
                OrganizationalProject::LEVEL_NATIONAL => OrganizationalProject::LEVELS[OrganizationalProject::LEVEL_NATIONAL],
            ],
            UserRole::DioceseAdmin => [
                OrganizationalProject::LEVEL_DIOCESE => OrganizationalProject::LEVELS[OrganizationalProject::LEVEL_DIOCESE],
            ],
            UserRole::JimboAdmin => [
                OrganizationalProject::LEVEL_JIMBO => OrganizationalProject::LEVELS[OrganizationalProject::LEVEL_JIMBO],
            ],
            UserRole::TawiAdmin => [
                OrganizationalProject::LEVEL_TAWI => OrganizationalProject::LEVELS[OrganizationalProject::LEVEL_TAWI],
            ],
        };
    }

    private function validateProject(Request $request, User $user): array
    {
        return $request->validate([
            'level' => ['required', Rule::in(array_keys($this->allowedLevels($user)))],
            'diocese_id' => ['nullable', 'integer'],
            'jimbo_id' => ['nullable', 'integer'],
            'tawi_id' => ['nullable', 'integer'],
            'department_id' => ['nullable', 'integer', 'exists:organizational_departments,id'],
            'name' => ['required', 'string', 'max:150'],
            'code' => ['nullable', 'string', 'max:30'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'status' => ['required', Rule::in(array_keys(OrganizationalProject::STATUSES))],
            'manager_name' => ['nullable', 'string', 'max:150'],
            'manager_phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\s\-()]{7,30}$/'],
        ], [], [
            'level' => 'ngazi',
            'name' => 'jina la mradi',
            'budget' => 'bajeti',
            'status' => 'hali ya mradi',
        ]);
    }

    private function resolveAndAuthorizeUnit(User $user, string $level, array $data): ?Model
    {
        if ($level === OrganizationalProject::LEVEL_NATIONAL) {
            Gate::authorize('manageForUnit', [OrganizationalProject::class, $level, null]);

            return null;
        }

        $unit = match ($level) {
            OrganizationalProject::LEVEL_DIOCESE => Diocese::query()->find($user->diocese_id ?? $data['diocese_id'] ?? null),
            OrganizationalProject::LEVEL_JIMBO => Jimbo::query()->find($user->jimbo_id ?? $data['jimbo_id'] ?? null),
            OrganizationalProject::LEVEL_TAWI => Tawi::query()->with('jimbo')->find($user->tawi_id ?? $data['tawi_id'] ?? null),
            default => null,
        };

        if ($unit === null) {
            throw ValidationException::withMessages(['org_unit' => 'Kitengo husika hakijapatikana.']);
        }

        if (! Gate::allows('manageForUnit', [OrganizationalProject::class, $level, $unit])) {
            abort(403, 'Huna mamlaka ya kusimamia miradi ya kitengo hiki.');
        }

        return $unit;
    }

    /** Only departments belonging to the user's own sector/unit (or the project's unit). */
    private function departmentsForUnit(User $user, ?OrganizationalProject $project = null)
    {
        $level = $project?->level ?? match ($user->role) {
            UserRole::SuperAdmin, UserRole::NationalAdmin => OrganizationalProject::LEVEL_NATIONAL,
            UserRole::DioceseAdmin => OrganizationalProject::LEVEL_DIOCESE,
            UserRole::JimboAdmin => OrganizationalProject::LEVEL_JIMBO,
            UserRole::TawiAdmin => OrganizationalProject::LEVEL_TAWI,
        };

        $unitType = $project?->projectable_type ?? match ($user->role) {
            UserRole::DioceseAdmin => 'diocese',
            UserRole::JimboAdmin => 'jimbo',
            UserRole::TawiAdmin => 'tawi',
            default => null,
        };

        $unitId = $project?->projectable_id ?? match ($user->role) {
            UserRole::DioceseAdmin => $user->diocese_id,
            UserRole::JimboAdmin => $user->jimbo_id,
            UserRole::TawiAdmin => $user->tawi_id,
            default => null,
        };

        return OrganizationalDepartment::query()
            ->where('is_active', true)
            ->where('level', $level)
            ->when(
                $level === OrganizationalProject::LEVEL_NATIONAL,
                fn (Builder $q) => $q->whereNull('departmentable_id'),
                fn (Builder $q) => $q->where('departmentable_type', $unitType)->where('departmentable_id', $unitId ?? 0)
            )
            ->orderBy('name')
            ->get(['id', 'name', 'level']);
    }

    private function ensureDepartmentMatchesUnit(mixed $departmentId, string $level, ?Model $unit): void
    {
        if (empty($departmentId)) {
            return;
        }

        $dept = OrganizationalDepartment::query()->find($departmentId);
        $matchesUnit = $dept
            && $dept->level === $level
            && (
                ($level === OrganizationalProject::LEVEL_NATIONAL && $dept->departmentable_id === null)
                || ($unit !== null && $dept->departmentable_type === $unit->getMorphClass() && (int) $dept->departmentable_id === (int) $unit->getKey())
            );

        if (! $matchesUnit) {
            throw ValidationException::withMessages([
                'department_id' => 'Idara iliyochaguliwa hailingani na ngazi au kitengo cha mradi huu.',
            ]);
        }
    }

    /** @return array{diocese: int|null, jimbo: int|null, tawi: int|null} */
    private function preselectedUnits(User $user): array
    {
        return ['diocese' => $user->diocese_id, 'jimbo' => $user->jimbo_id, 'tawi' => $user->tawi_id];
    }

    /** @return array{diocese: int|null, jimbo: int|null, tawi: int|null} */
    private function selectedFromProject(OrganizationalProject $project): array
    {
        $unit = $project->projectable;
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
