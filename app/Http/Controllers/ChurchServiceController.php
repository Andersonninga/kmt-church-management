<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\ChurchService;
use App\Models\Jimbo;
use App\Models\ServiceOffering;
use App\Models\Tawi;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ChurchServiceController extends Controller
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', ChurchService::class);
        $user = $request->user();

        $base = ChurchService::query()->visibleTo($user);

        $services = (clone $base)
            ->with('serviceable')
            ->withSum('offerings', 'amount')
            ->when(array_key_exists((string) $request->input('level'), ChurchService::LEVELS),
                fn (Builder $q) => $q->where('level', $request->input('level')))
            ->when($request->filled('from'), fn (Builder $q) => $q->whereDate('service_date', '>=', $request->input('from')))
            ->when($request->filled('to'), fn (Builder $q) => $q->whereDate('service_date', '<=', $request->input('to')))
            ->search($request->input('q'))
            ->latest('service_date')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $totalOfferings = (float) ServiceOffering::query()
            ->whereIn('church_service_id', (clone $base)->select('id'))
            ->sum('amount');

        $totalAttendance = (int) (clone $base)->sum('attendance_total');

        return view('services.index', [
            'services' => $services,
            'totalServices' => (clone $base)->count(),
            'totalOfferings' => $totalOfferings,
            'totalAttendance' => $totalAttendance,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', ChurchService::class);
        $user = $request->user();
        $allowed = $this->allowedLevels($user);

        $defaultLevel = $request->input('level');
        if (! array_key_exists((string) $defaultLevel, $allowed)) {
            $defaultLevel = array_key_first($allowed);
        }

        return view('services.create', [
            'service' => new ChurchService([
                'level' => $defaultLevel,
                'service_date' => today(),
                'service_name' => 'Ibada ya Jumapili',
            ]),
            'allowedLevels' => $allowed,
            'selected' => $this->preselectedUnits($request, $user),
            'offerings' => [
                ['offering_type' => 'Sadaka ya Kawaida', 'amount' => '', 'notes' => ''],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', ChurchService::class);
        $user = $request->user();

        $data = $this->validateService($request, $user);
        $unit = $this->resolveAndAuthorizeUnit($user, $data['level'], $data);

        $service = DB::transaction(function () use ($data, $unit, $user) {
            $attendance = $this->normalizeAttendance($data);

            $service = ChurchService::create(Arr::only($data, [
                'level', 'service_date', 'service_name', 'preacher', 'first_reading', 'second_reading', 'sermon', 'scripture_reading', 'announcements', 'notes',
            ]) + $attendance + [
                'serviceable_type' => $unit->getMorphClass(),
                'serviceable_id' => $unit->getKey(),
                'recorded_by' => $user->id,
            ]);

            $this->syncOfferings($service, $data['offerings'] ?? []);

            return $service;
        });

        $this->audit->log('service.created', $service,
            "Ibada \"{$service->service_name}\" ({$service->service_date->format('d/m/Y')}) imerekodiwa kwa {$service->levelLabel()}: {$service->unitName()}.");

        return redirect()->route('services.show', $service)
            ->with('success', 'Kumbukumbu ya Ibada imehifadhiwa.');
    }

    public function show(ChurchService $service): View
    {
        $this->authorize('view', $service);
        $service->load(['serviceable', 'offerings', 'recorder:id,name']);

        return view('services.show', [
            'service' => $service,
            'totalOfferings' => (float) $service->offerings->sum('amount'),
        ]);
    }

    public function edit(Request $request, ChurchService $service): View
    {
        $this->authorize('update', $service);
        $service->load(['serviceable', 'offerings']);

        $offerings = $service->offerings->map(fn (ServiceOffering $o) => [
            'offering_type' => $o->offering_type,
            'amount' => (string) $o->amount,
            'notes' => (string) ($o->notes ?? ''),
        ])->values()->all();

        if ($offerings === []) {
            $offerings = [['offering_type' => 'Sadaka ya Kawaida', 'amount' => '', 'notes' => '']];
        }

        return view('services.edit', [
            'service' => $service,
            'allowedLevels' => $this->allowedLevels($request->user()),
            'selected' => $this->selectedFromService($service),
            'offerings' => $offerings,
        ]);
    }

    public function update(Request $request, ChurchService $service): RedirectResponse
    {
        $this->authorize('update', $service);
        $user = $request->user();

        $data = $this->validateService($request, $user);
        $unit = $this->resolveAndAuthorizeUnit($user, $data['level'], $data);

        DB::transaction(function () use ($service, $data, $unit) {
            $attendance = $this->normalizeAttendance($data);

            $service->fill(Arr::only($data, [
                'level', 'service_date', 'service_name', 'preacher', 'first_reading', 'second_reading', 'sermon', 'scripture_reading', 'announcements', 'notes',
            ]) + $attendance + [
                'serviceable_type' => $unit->getMorphClass(),
                'serviceable_id' => $unit->getKey(),
            ])->save();

            $this->syncOfferings($service, $data['offerings'] ?? []);
        });

        $this->audit->log('service.updated', $service,
            "Kumbukumbu ya Ibada \"{$service->service_name}\" ({$service->service_date->format('d/m/Y')}) imesasishwa.");

        return redirect()->route('services.show', $service)
            ->with('success', 'Kumbukumbu ya Ibada imehifadhiwa.');
    }

    public function destroy(ChurchService $service): RedirectResponse
    {
        $this->authorize('delete', $service);

        $name = $service->service_name;
        $unitUrl = $service->unitUrl();
        $service->delete();

        $this->audit->log('service.deleted', $service, "Kumbukumbu ya Ibada \"{$name}\" imeondolewa.");

        return redirect()->to($unitUrl ?? route('services.index'))
            ->with('success', "Kumbukumbu ya Ibada \"{$name}\" imeondolewa.");
    }

    /** @return array<string, string> */
    private function allowedLevels(User $user): array
    {
        return match ($user->role) {
            UserRole::TawiAdmin => [ChurchService::LEVEL_TAWI => ChurchService::LEVELS[ChurchService::LEVEL_TAWI]],
            default => ChurchService::LEVELS,
        };
    }

    private function validateService(Request $request, User $user): array
    {
        return $request->validate([
            'level' => ['required', Rule::in(array_keys($this->allowedLevels($user)))],
            'diocese_id' => ['nullable', 'integer'],
            'jimbo_id' => ['nullable', 'integer'],
            'tawi_id' => ['nullable', 'integer'],
            'service_date' => ['required', 'date', 'before_or_equal:today'],
            'service_name' => ['required', 'string', 'max:150'],
            'preacher' => ['nullable', 'string', 'max:150'],
            'first_reading' => ['nullable', 'string', 'max:200'],
            'second_reading' => ['nullable', 'string', 'max:200'],
            'sermon' => ['nullable', 'string', 'max:200'],
            'scripture_reading' => ['nullable', 'string', 'max:200'],
            'attendance_adults' => ['nullable', 'integer', 'min:0'],
            'attendance_men' => ['nullable', 'integer', 'min:0'],
            'attendance_women' => ['nullable', 'integer', 'min:0'],
            'attendance_youth' => ['nullable', 'integer', 'min:0'],
            'attendance_children' => ['nullable', 'integer', 'min:0'],
            'attendance_total' => ['nullable', 'integer', 'min:0'],
            'announcements' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'offerings' => ['nullable', 'array'],
            'offerings.*.offering_type' => ['required_with:offerings.*.amount', 'nullable', 'string', 'max:100'],
            'offerings.*.amount' => ['required_with:offerings.*.offering_type', 'nullable', 'numeric', 'min:0.01', 'max:9999999999999'],
            'offerings.*.notes' => ['nullable', 'string', 'max:255'],
        ], [], [
            'level' => 'ngazi',
            'service_date' => 'tarehe ya ibada',
            'service_name' => 'jina la ibada',
            'offerings.*.offering_type' => 'aina ya sadaka',
            'offerings.*.amount' => 'kiasi cha sadaka',
        ]);
    }

    private function resolveAndAuthorizeUnit(User $user, string $level, array $data): Model
    {
        $unit = match ($level) {
            ChurchService::LEVEL_JIMBO => Jimbo::query()->find($data['jimbo_id'] ?? null),
            ChurchService::LEVEL_TAWI => Tawi::query()->with('jimbo')->find($data['tawi_id'] ?? null),
            default => null,
        };

        if ($unit === null) {
            throw ValidationException::withMessages(['org_unit' => 'Tafadhali chagua Jimbo au Tawi husika.']);
        }

        if (! Gate::allows('manageForUnit', [ChurchService::class, $level, $unit])) {
            abort(403, 'Huna mamlaka ya kurekodi ibada kwenye kitengo hiki.');
        }

        return $unit;
    }

    private function normalizeAttendance(array $data): array
    {
        $adults = (int) ($data['attendance_adults'] ?? 0);
        $children = (int) ($data['attendance_children'] ?? 0);
        $sum = $adults + $children;
        $total = (int) ($data['attendance_total'] ?? 0);

        return [
            'attendance_adults' => $adults,
            'attendance_children' => $children,
            'attendance_total' => $sum > 0 ? $sum : $total,
        ];
    }

    private function syncOfferings(ChurchService $service, array $rows): void
    {
        $service->offerings()->delete();

        foreach ($rows as $row) {
            $type = trim((string) ($row['offering_type'] ?? ''));
            $amount = $row['amount'] ?? null;
            if ($type !== '' && $amount !== null && (float) $amount > 0) {
                $service->offerings()->create([
                    'offering_type' => $type,
                    'amount' => $amount,
                    'notes' => $row['notes'] ?? null,
                ]);
            }
        }
    }

    /** @return array{diocese: int|null, jimbo: int|null, tawi: int|null} */
    private function preselectedUnits(Request $request, User $user): array
    {
        $tawi = $request->filled('tawi_id') ? Tawi::query()->with('jimbo')->find($request->integer('tawi_id')) : null;
        $jimbo = $tawi?->jimbo ?? ($request->filled('jimbo_id') ? Jimbo::query()->find($request->integer('jimbo_id')) : null);
        $dioceseId = $jimbo?->diocese_id ?? $user->diocese_id;

        return ['diocese' => $dioceseId, 'jimbo' => $jimbo?->id ?? $user->jimbo_id, 'tawi' => $tawi?->id ?? $user->tawi_id];
    }

    /** @return array{diocese: int|null, jimbo: int|null, tawi: int|null} */
    private function selectedFromService(ChurchService $service): array
    {
        $unit = $service->serviceable;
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
