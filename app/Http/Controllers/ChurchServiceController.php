<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\ChurchService;
use App\Models\ChurchServicePerson;
use App\Models\ChurchServicePhoto;
use App\Models\Jimbo;
use App\Models\Member;
use App\Models\ServiceOffering;
use App\Models\Tawi;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CodeGenerator;
use App\Services\DocumentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChurchServiceController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly CodeGenerator $codes,
    ) {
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
            'people' => [],
            'existingPhotos' => collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', ChurchService::class);
        $user = $request->user();

        $data = $this->validateService($request, $user);
        $unit = $this->resolveAndAuthorizeUnit($user, $data['level'], $data);

        $service = DB::transaction(function () use ($data, $unit, $user, $request) {
            $attendance = $this->normalizeAttendance($data);

            $service = ChurchService::create(Arr::only($data, [
                'level', 'service_date', 'service_name', 'preacher', 'first_reading', 'second_reading', 'sermon', 'scripture_reading', 'announcements', 'notes',
            ]) + $attendance + [
                'serviceable_type' => $unit->getMorphClass(),
                'serviceable_id' => $unit->getKey(),
                'recorded_by' => $user->id,
            ]);

            $this->syncOfferings($service, $data['offerings'] ?? []);
            $this->syncPeople($service, $unit, $data['people'] ?? [], $user);
            $this->syncPhotos($service, $request, $user);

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
        $service->load(['serviceable', 'offerings', 'people.member:id,membership_number', 'photos', 'recorder:id,name']);

        return view('services.show', [
            'service' => $service,
            'totalOfferings' => (float) $service->offerings->sum('amount'),
        ]);
    }

    public function edit(Request $request, ChurchService $service): View
    {
        $this->authorize('update', $service);
        $service->load(['serviceable', 'offerings', 'people', 'photos']);

        $offerings = $service->offerings->map(fn (ServiceOffering $o) => [
            'offering_type' => $o->offering_type,
            'amount' => (string) $o->amount,
            'notes' => (string) ($o->notes ?? ''),
        ])->values()->all();

        if ($offerings === []) {
            $offerings = [['offering_type' => 'Sadaka ya Kawaida', 'amount' => '', 'notes' => '']];
        }

        $people = $service->people->map(fn (ChurchServicePerson $p) => [
            'id' => $p->id,
            'category' => $p->category,
            'first_name' => $p->first_name,
            'middle_name' => (string) ($p->middle_name ?? ''),
            'last_name' => $p->last_name,
            'gender' => $p->gender,
            'phone' => (string) ($p->phone ?? ''),
            'origin' => (string) ($p->origin ?? ''),
            'notes' => (string) ($p->notes ?? ''),
        ])->values()->all();

        return view('services.edit', [
            'service' => $service,
            'allowedLevels' => $this->allowedLevels($request->user()),
            'selected' => $this->selectedFromService($service),
            'offerings' => $offerings,
            'people' => $people,
            'existingPhotos' => $service->photos,
        ]);
    }

    public function update(Request $request, ChurchService $service): RedirectResponse
    {
        $this->authorize('update', $service);
        $user = $request->user();

        $data = $this->validateService($request, $user, $service);
        $unit = $this->resolveAndAuthorizeUnit($user, $data['level'], $data);

        DB::transaction(function () use ($service, $data, $unit, $request, $user) {
            $attendance = $this->normalizeAttendance($data);

            $service->fill(Arr::only($data, [
                'level', 'service_date', 'service_name', 'preacher', 'first_reading', 'second_reading', 'sermon', 'scripture_reading', 'announcements', 'notes',
            ]) + $attendance + [
                'serviceable_type' => $unit->getMorphClass(),
                'serviceable_id' => $unit->getKey(),
            ])->save();

            $this->syncOfferings($service, $data['offerings'] ?? []);
            $this->syncPeople($service, $unit, $data['people'] ?? [], $user);
            $this->syncPhotos($service, $request, $user);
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

    public function viewPhoto(ChurchService $service, ChurchServicePhoto $photo): BinaryFileResponse
    {
        $this->authorize('view', $service);
        abort_unless((int) $photo->church_service_id === (int) $service->id, 404);
        abort_unless(Storage::disk(DocumentService::DISK)->exists($photo->file_path), 404, 'Picha haipatikani.');

        return response()->file(Storage::disk(DocumentService::DISK)->path($photo->file_path), [
            'Content-Type' => $photo->mime_type ?: 'image/jpeg',
            'Content-Disposition' => 'inline; filename="'.addslashes($photo->original_name).'"',
        ]);
    }

    public function downloadPhoto(ChurchService $service, ChurchServicePhoto $photo): StreamedResponse
    {
        $this->authorize('view', $service);
        abort_unless((int) $photo->church_service_id === (int) $service->id, 404);
        abort_unless(Storage::disk(DocumentService::DISK)->exists($photo->file_path), 404, 'Picha haipatikani.');

        return Storage::disk(DocumentService::DISK)->download($photo->file_path, $photo->original_name);
    }

    /** Each Jimbo/Tawi records only its OWN services. @return array<string, string> */
    private function allowedLevels(User $user): array
    {
        return match ($user->role) {
            UserRole::TawiAdmin => [ChurchService::LEVEL_TAWI => ChurchService::LEVELS[ChurchService::LEVEL_TAWI]],
            UserRole::JimboAdmin => [ChurchService::LEVEL_JIMBO => ChurchService::LEVELS[ChurchService::LEVEL_JIMBO]],
            default => [],
        };
    }

    private function validateService(Request $request, User $user, ?ChurchService $existing = null): array
    {
        $data = $request->validate([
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
            'people' => ['nullable', 'array'],
            'people.*.id' => ['nullable', 'integer'],
            'people.*.category' => ['required_with:people.*.first_name', 'nullable', Rule::in(array_keys(ChurchServicePerson::CATEGORIES))],
            'people.*.first_name' => ['required_with:people.*.last_name', 'nullable', 'string', 'max:80'],
            'people.*.middle_name' => ['nullable', 'string', 'max:80'],
            'people.*.last_name' => ['required_with:people.*.first_name', 'nullable', 'string', 'max:80'],
            'people.*.gender' => ['nullable', 'in:male,female'],
            'people.*.phone' => ['nullable', 'string', 'max:30'],
            'people.*.origin' => ['nullable', 'string', 'max:200'],
            'people.*.notes' => ['nullable', 'string', 'max:500'],
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['integer'],
            'existing_captions' => ['nullable', 'array'],
            'existing_captions.*' => ['nullable', 'string', 'max:255'],
            'photos' => ['nullable', 'array', 'max:3'],
            'photo_captions' => ['nullable', 'array'],
            'photo_captions.*' => ['nullable', 'string', 'max:255'],
            'photos.*' => [
                'file',
                'max:300',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value instanceof UploadedFile && ! str_starts_with(strtolower((string) $value->getMimeType()), 'image/')) {
                        $fail('Faili lazima liwe aina yoyote ya picha (image).');
                    }
                },
            ],
        ], [
            'photos.max' => 'Unaweza kupakia picha zisizozidi 3 kwa kila ibada.',
            'photos.*.max' => 'Kila picha isizidi ukubwa wa 300KB.',
        ], [
            'level' => 'ngazi',
            'service_date' => 'tarehe ya ibada',
            'service_name' => 'jina la ibada',
            'offerings.*.offering_type' => 'aina ya sadaka',
            'offerings.*.amount' => 'kiasi cha sadaka',
            'photos' => 'picha za ibada',
            'photos.*' => 'picha ya ibada',
        ]);

        $existingCount = $existing ? $existing->photos()->count() : 0;
        $removeIds = array_map('intval', $request->input('remove_photos', []));
        $removeCount = $existing && $removeIds !== [] ? $existing->photos()->whereIn('id', $removeIds)->count() : 0;
        $keptCount = max(0, $existingCount - $removeCount);
        $uploadedCount = count($request->file('photos', []));

        if (($keptCount + $uploadedCount) > 3) {
            throw ValidationException::withMessages([
                'photos' => 'Unaweza kupakia picha zisizozidi 3 kwa kila ibada.',
            ]);
        }

        return $data;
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

    private function syncPeople(ChurchService $service, Model $unit, array $rows, User $user): void
    {
        $existingPeople = $service->people()->get()->keyBy('id');
        $keptIds = [];

        $tawiId = $unit instanceof Tawi ? $unit->id : null;
        $jimbo = $unit instanceof Tawi ? $unit->jimbo()->with('diocese')->first() : $unit->loadMissing('diocese');
        $jimboId = $jimbo?->id;

        foreach ($rows as $row) {
            $first = trim((string) ($row['first_name'] ?? ''));
            $last = trim((string) ($row['last_name'] ?? ''));
            $category = (string) ($row['category'] ?? '');
            if ($first === '' || $last === '' || ! array_key_exists($category, ChurchServicePerson::CATEGORIES)) {
                continue;
            }

            $middle = trim((string) ($row['middle_name'] ?? '')) ?: null;
            $gender = in_array(($row['gender'] ?? 'male'), ['male', 'female'], true) ? $row['gender'] : 'male';
            $phone = trim((string) ($row['phone'] ?? '')) ?: null;
            $origin = trim((string) ($row['origin'] ?? '')) ?: null;
            $notes = trim((string) ($row['notes'] ?? '')) ?: null;

            $membershipOrigin = match ($category) {
                ChurchServicePerson::CATEGORY_BAPTIZED => 'baptized',
                ChurchServicePerson::CATEGORY_WELCOMED => 'welcomed_other_church',
                default => 'visitor',
            };

            $personId = ! empty($row['id']) ? (int) $row['id'] : null;
            /** @var ChurchServicePerson|null $person */
            $person = $personId ? $existingPeople->get($personId) : null;

            $member = $person?->member;
            if (! $member) {
                $member = new Member([
                    'first_name' => $first,
                    'middle_name' => $middle,
                    'last_name' => $last,
                    'gender' => $gender,
                    'phone' => $phone,
                    'joined_on' => $service->service_date,
                    'membership_origin' => $membershipOrigin,
                    'membership_origin_other' => $origin,
                    'is_active' => true,
                ]);
                $member->tawi_id = $tawiId;
                $member->jimbo_id = $jimboId;
                $member->membership_number = $this->codes->nextMemberNumber($jimbo);
                $member->created_by = $user->id;
                $member->save();
            } else {
                $member->fill([
                    'first_name' => $first,
                    'middle_name' => $middle,
                    'last_name' => $last,
                    'gender' => $gender,
                    'phone' => $phone,
                    'membership_origin' => $membershipOrigin,
                    'membership_origin_other' => $origin,
                ])->save();
            }

            if ($person) {
                $person->update([
                    'category' => $category,
                    'member_id' => $member->id,
                    'first_name' => $first,
                    'middle_name' => $middle,
                    'last_name' => $last,
                    'gender' => $gender,
                    'phone' => $phone,
                    'origin' => $origin,
                    'notes' => $notes,
                ]);
                $keptIds[] = $person->id;
            } else {
                $created = $service->people()->create([
                    'category' => $category,
                    'member_id' => $member->id,
                    'first_name' => $first,
                    'middle_name' => $middle,
                    'last_name' => $last,
                    'gender' => $gender,
                    'phone' => $phone,
                    'origin' => $origin,
                    'notes' => $notes,
                ]);
                $keptIds[] = $created->id;
            }
        }

        if ($keptIds === []) {
            $service->people()->delete();
        } else {
            $service->people()->whereNotIn('id', $keptIds)->delete();
        }
    }

    private function syncPhotos(ChurchService $service, Request $request, User $user): void
    {
        $removeIds = array_map('intval', $request->input('remove_photos', []));
        if ($removeIds !== []) {
            $toRemove = $service->photos()->whereIn('id', $removeIds)->get();
            foreach ($toRemove as $photo) {
                Storage::disk(DocumentService::DISK)->delete($photo->file_path);
                $photo->delete();
            }
        }

        $existingCaptions = $request->input('existing_captions', []);
        foreach ($service->photos()->get() as $photo) {
            if (array_key_exists((string) $photo->id, $existingCaptions)) {
                $caption = trim((string) $existingCaptions[$photo->id]);
                $photo->update(['caption' => $caption !== '' ? $caption : null]);
            }
        }

        $captions = $request->input('photo_captions', []);
        foreach ($request->file('photos', []) as $idx => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $storedPath = $file->store("church-services/{$service->id}/photos", DocumentService::DISK);
            $caption = trim((string) ($captions[$idx] ?? ''));

            $service->photos()->create([
                'file_path' => $storedPath,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => (string) ($file->getMimeType() ?: $file->getClientMimeType() ?: 'image/jpeg'),
                'file_size' => (int) ($file->getSize() ?: 0),
                'caption' => $caption !== '' ? $caption : null,
                'uploaded_by' => $user->id,
            ]);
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
