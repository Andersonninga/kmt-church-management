<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\OrganizationException;
use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\Tawi;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Registration, update and activation rules for Dioceses, Majimbo and Matawi.
 * All writes go through here so every change is validated and logged.
 */
class OrganizationService
{
    public function __construct(
        private readonly CodeGenerator $codes,
        private readonly OrganizationActivity $activity,
        private readonly DocumentService $documents,
    ) {
    }

    // ------------------------------------------------------------------ registration

    public function registerDiocese(array $data, User $user, ?string $manualCode = null, ?UploadedFile $document = null, array $documentMeta = [], ?array $adminAccount = null): Diocese
    {
        return DB::transaction(function () use ($data, $user, $manualCode, $document, $documentMeta, $adminAccount) {
            $diocese = new Diocese($data);
            $diocese->code = $manualCode ?: $this->codes->next('diocese');

            return $this->finishRegistration($diocese, $user, $document, $documentMeta,
                "Dayosisi \"{$diocese->name}\" ({$diocese->code}) imesajiliwa chini ya KMT Baraza Kuu.", $adminAccount);
        });
    }

    public function registerJimbo(Diocese $diocese, array $data, User $user, ?UploadedFile $document = null, array $documentMeta = [], ?array $adminAccount = null): Jimbo
    {
        return DB::transaction(function () use ($diocese, $data, $user, $document, $documentMeta, $adminAccount) {
            $parent = Diocese::query()->whereKey($diocese->getKey())->lockForUpdate()->first();
            if (! $parent || ! $parent->is_active) {
                throw new OrganizationException('Dayosisi hii haitumiki kwa sasa; huwezi kusajili Jimbo jipya chini yake.');
            }

            $jimbo = new Jimbo($data);
            $jimbo->diocese_id = $parent->id;
            $jimbo->code = $this->codes->next('jimbo');

            return $this->finishRegistration($jimbo, $user, $document, $documentMeta,
                "Jimbo \"{$jimbo->name}\" ({$jimbo->code}) limesajiliwa chini ya Dayosisi {$parent->name}.", $adminAccount);
        });
    }

    public function registerTawi(Jimbo $jimbo, array $data, User $user, ?UploadedFile $document = null, array $documentMeta = [], ?array $adminAccount = null): Tawi
    {
        return DB::transaction(function () use ($jimbo, $data, $user, $document, $documentMeta, $adminAccount) {
            $parent = Jimbo::query()->whereKey($jimbo->getKey())->lockForUpdate()->first();
            if (! $parent || ! $parent->is_active || ! $parent->diocese?->is_active) {
                throw new OrganizationException('Jimbo hili (au Dayosisi yake) halitumiki kwa sasa; huwezi kusajili Tawi jipya chini yake.');
            }

            $tawi = new Tawi($data);
            $tawi->jimbo_id = $parent->id;
            $tawi->code = $this->codes->next('tawi');

            return $this->finishRegistration($tawi, $user, $document, $documentMeta,
                "Tawi \"{$tawi->name}\" ({$tawi->code}) limesajiliwa chini ya Jimbo {$parent->name}.", $adminAccount);
        });
    }

    private function finishRegistration(Model $unit, User $user, ?UploadedFile $document, array $documentMeta, string $description, ?array $adminAccount = null): Model
    {
        $unit->forceFill([
            'is_active' => true,
            'status_changed_at' => now(),
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ])->save();

        $this->activity->record($unit, 'registered', $description, [], $unit->auditSnapshot());

        if ($document) {
            $this->documents->store($unit, $document, $documentMeta, $user);
        }

        if ($adminAccount) {
            $role = match (true) {
                $unit instanceof Diocese => UserRole::DioceseAdmin,
                $unit instanceof Jimbo => UserRole::JimboAdmin,
                $unit instanceof Tawi => UserRole::TawiAdmin,
            };

            if ($user->canAssign($role, $unit)) {
                $newAdmin = User::create([
                    'name' => $adminAccount['name'],
                    'title' => $adminAccount['title'] ?? null,
                    'email' => $adminAccount['email'],
                    'password' => $adminAccount['password'],
                    'role' => $role,
                    $role->unitColumn() => $unit->getKey(),
                    'is_active' => true,
                ]);

                $this->activity->record($unit, 'admin_created',
                    "Akaunti ya kuingia ({$newAdmin->email}) imeundwa kwa {$unit->unitLabel()} {$unit->name}.",
                    [], ['user_id' => $newAdmin->id, 'email' => $newAdmin->email, 'role' => $role->value]);
            }
        }

        return $unit;
    }

    // ------------------------------------------------------------------ update

    /** @return bool whether anything changed */
    public function update(Model $unit, array $data, User $user): bool
    {
        return DB::transaction(function () use ($unit, $data, $user) {
            $unit->fill($data);
            if (! $unit->isDirty()) {
                return false;
            }

            $new = $unit->getDirty();
            $old = array_intersect_key($unit->getRawOriginal(), $new);

            $unit->updated_by = $user->id;
            $unit->save();

            $this->activity->record($unit, 'updated',
                "Taarifa za {$unit->unitLabel()} \"{$unit->name}\" ({$unit->code}) zimehaririwa.", $old, $new);

            return true;
        });
    }

    // ------------------------------------------------------------------ status

    public function toggleStatus(Model $unit, User $user, ?string $reason): bool
    {
        return DB::transaction(function () use ($unit, $user, $reason) {
            $activate = ! $unit->is_active;

            $activate ? $this->assertParentActive($unit) : $this->assertNoActiveChildren($unit);

            $old = ['is_active' => $unit->is_active, 'status_reason' => $unit->status_reason];

            $unit->forceFill([
                'is_active' => $activate,
                'status_changed_at' => now(),
                'status_reason' => $reason,
                'updated_by' => $user->id,
            ])->save();

            $verb = $activate ? 'imewashwa (active)' : 'imezimwa (inactive)';
            $this->activity->record($unit, $activate ? 'activated' : 'deactivated',
                "{$unit->unitLabel()} \"{$unit->name}\" {$verb}.".($reason ? " Sababu: {$reason}" : ''),
                $old, ['is_active' => $activate, 'status_reason' => $reason]);

            return $activate;
        });
    }

    private function assertParentActive(Model $unit): void
    {
        if ($unit instanceof Jimbo && ! $unit->diocese?->is_active) {
            throw new OrganizationException('Washa Dayosisi mzazi kwanza kabla ya kuwasha Jimbo hili.');
        }

        if ($unit instanceof Tawi && (! $unit->jimbo?->is_active || ! $unit->jimbo->diocese?->is_active)) {
            throw new OrganizationException('Washa Jimbo (na Dayosisi) mzazi kwanza kabla ya kuwasha Tawi hili.');
        }
    }

    private function assertNoActiveChildren(Model $unit): void
    {
        if ($unit instanceof Diocese && $unit->majimbo()->active()->exists()) {
            throw new OrganizationException('Dayosisi hii ina Majimbo yanayotumika. Zima Majimbo yote kwanza (au yahamishe) kabla ya kuizima Dayosisi.');
        }

        if ($unit instanceof Jimbo && $unit->tawis()->active()->exists()) {
            throw new OrganizationException('Jimbo hili lina Matawi yanayotumika. Zima Matawi yote kwanza (au yahamishe) kabla ya kulizima Jimbo.');
        }
    }
}
