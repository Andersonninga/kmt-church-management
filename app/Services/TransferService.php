<?php

namespace App\Services;

use App\Enums\TransferStatus;
use App\Exceptions\OrganizationException;
use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\OrganizationalTransfer;
use App\Models\Tawi;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Controlled transfers:  Tawi  → another Jimbo,  Jimbo → another Diocese.
 *
 * A transfer is only a REQUEST until an authorized approver approves it.
 * On approval the parent foreign key is changed inside a transaction and the
 * move is written to the immutable history twice: once in the context of the
 * old parent (transferred_out) and once in the new (transferred_in), so
 * historical ownership is never silently rewritten.
 */
class TransferService
{
    public function __construct(private readonly OrganizationActivity $activity)
    {
    }

    public function request(Model $unit, Model $target, string $reason, User $user): OrganizationalTransfer
    {
        return DB::transaction(function () use ($unit, $target, $reason, $user) {
            // Lock the unit row so concurrent requests for the same unit are serialized.
            $unit::query()->whereKey($unit->getKey())->lockForUpdate()->first();

            if (OrganizationalTransfer::query()->pending()->forUnit($unit)->exists()) {
                throw new OrganizationException('Tayari kuna ombi la uhamisho linalosubiri idhini kwa kitengo hiki.');
            }
            if (! $unit->is_active) {
                throw new OrganizationException('Kitengo kisichotumika hakiwezi kuhamishwa. Kiwashe kwanza.');
            }
            if (! $target->is_active) {
                throw new OrganizationException('Mzazi mpya uliyemchagua hatumiki kwa sasa.');
            }

            if ($unit instanceof Jimbo && $target instanceof Diocese) {
                if (User::sameId($unit->diocese_id, $target->id)) {
                    throw new OrganizationException('Jimbo hili tayari liko chini ya Dayosisi hiyo.');
                }
                $attributes = [
                    'unit_type' => OrganizationalTransfer::TYPE_JIMBO,
                    'jimbo_id' => $unit->id,
                    'from_diocese_id' => $unit->diocese_id,
                    'to_diocese_id' => $target->id,
                ];
                $from = $unit->diocese;
            } elseif ($unit instanceof Tawi && $target instanceof Jimbo) {
                if (User::sameId($unit->jimbo_id, $target->id)) {
                    throw new OrganizationException('Tawi hili tayari liko chini ya Jimbo hilo.');
                }
                if (! $target->diocese?->is_active) {
                    throw new OrganizationException('Dayosisi ya Jimbo uliyelichagua haitumiki kwa sasa.');
                }
                $attributes = [
                    'unit_type' => OrganizationalTransfer::TYPE_TAWI,
                    'tawi_id' => $unit->id,
                    'from_jimbo_id' => $unit->jimbo_id,
                    'to_jimbo_id' => $target->id,
                    'from_diocese_id' => $unit->jimbo?->diocese_id,
                    'to_diocese_id' => $target->diocese_id,
                ];
                $from = $unit->jimbo;
            } else {
                throw new OrganizationException('Aina ya uhamisho haikubaliki. Tawi huhamishiwa Jimbo; Jimbo huhamishiwa Dayosisi.');
            }

            $transfer = OrganizationalTransfer::create($attributes + [
                'reason' => $reason,
                'requested_by' => $user->id,
                'requested_at' => now(),
                'status' => TransferStatus::Pending,
            ]);

            $this->activity->record($unit, 'transfer_requested',
                "Ombi la kuhamisha {$unit->unitLabel()} \"{$unit->name}\" kutoka {$from?->name} kwenda {$target->name} limewasilishwa. Sababu: {$reason}",
                ['parent' => $from?->displayName()], ['parent' => $target->displayName()], $transfer);

            return $transfer;
        });
    }

    public function approve(OrganizationalTransfer $transfer, User $approver, ?string $notes = null): OrganizationalTransfer
    {
        return DB::transaction(function () use ($transfer, $approver, $notes) {
            $transfer = $this->lockPending($transfer);

            if ($transfer->isJimboTransfer()) {
                $unit = Jimbo::query()->whereKey($transfer->jimbo_id)->lockForUpdate()->firstOrFail();
                $from = Diocese::withTrashed()->findOrFail($transfer->from_diocese_id);
                $to = Diocese::query()->findOrFail($transfer->to_diocese_id);

                if (! User::sameId($unit->diocese_id, $from->id)) {
                    throw new OrganizationException('Muundo wa kitengo hiki umebadilika tangu ombi lilipowasilishwa. Tafadhali wasilisha ombi jipya.');
                }
                if (! $to->is_active) {
                    throw new OrganizationException('Dayosisi lengwa haitumiki kwa sasa; ombi haliwezi kuidhinishwa.');
                }

                $oldLineage = $unit->lineage();
                $unit->forceFill(['diocese_id' => $to->id, 'updated_by' => $approver->id])->save();
                $unit->unsetRelation('diocese');
            } else {
                $unit = Tawi::query()->whereKey($transfer->tawi_id)->lockForUpdate()->firstOrFail();
                $from = Jimbo::withTrashed()->findOrFail($transfer->from_jimbo_id);
                $to = Jimbo::query()->findOrFail($transfer->to_jimbo_id);

                if (! User::sameId($unit->jimbo_id, $from->id)
                    || ! User::sameId($from->diocese_id, $transfer->from_diocese_id)
                    || ! User::sameId($to->diocese_id, $transfer->to_diocese_id)) {
                    throw new OrganizationException('Muundo wa vitengo husika umebadilika tangu ombi lilipowasilishwa. Tafadhali wasilisha ombi jipya.');
                }
                if (! $to->is_active || ! $to->diocese?->is_active) {
                    throw new OrganizationException('Jimbo lengwa (au Dayosisi yake) halitumiki kwa sasa; ombi haliwezi kuidhinishwa.');
                }

                $oldLineage = $unit->lineage();
                $unit->forceFill(['jimbo_id' => $to->id, 'updated_by' => $approver->id])->save();
                $unit->unsetRelation('jimbo');
            }

            $transfer->forceFill([
                'status' => TransferStatus::Approved,
                'reviewed_by' => $approver->id,
                'reviewed_at' => now(),
                'review_notes' => $notes,
                'transferred_at' => now(),
            ])->save();

            $newLineage = $unit->lineage();
            $description = "{$unit->unitLabel()} \"{$unit->name}\" ({$unit->code}) limehamishwa kutoka {$from->displayName()} kwenda {$to->displayName()}.";
            $old = ['parent_id' => $from->id, 'parent' => $from->displayName()] + $oldLineage;
            $new = ['parent_id' => $to->id, 'parent' => $to->displayName()] + $newLineage;

            // Recorded in the context of the OLD parent - its history stays intact.
            $this->activity->record($unit, 'transferred_out', $description, $old, $new, $transfer, $oldLineage);
            // Recorded in the context of the NEW parent.
            $this->activity->record($unit, 'transferred_in', $description, $old, $new, $transfer, $newLineage);

            // A Jimbo moves with all its Matawi: record the change on each Tawi.
            if ($unit instanceof Jimbo) {
                $unit->tawis()->withTrashed()->each(function (Tawi $tawi) use ($unit, $from, $to, $transfer) {
                    $this->activity->record($tawi, 'parent_transferred',
                        "Jimbo la Tawi hili ({$unit->name}) limehamishwa kutoka Dayosisi {$from->name} kwenda Dayosisi {$to->name}.",
                        ['diocese_id' => $from->id], ['diocese_id' => $to->id], $transfer);
                });
            }

            return $transfer;
        });
    }

    public function reject(OrganizationalTransfer $transfer, User $reviewer, string $notes): OrganizationalTransfer
    {
        return $this->close($transfer, $reviewer, TransferStatus::Rejected, $notes, 'transfer_rejected', 'limekataliwa');
    }

    public function cancel(OrganizationalTransfer $transfer, User $user, ?string $notes = null): OrganizationalTransfer
    {
        return $this->close($transfer, $user, TransferStatus::Cancelled, $notes, 'transfer_cancelled', 'limesitishwa');
    }

    private function close(OrganizationalTransfer $transfer, User $user, TransferStatus $status, ?string $notes, string $event, string $verb): OrganizationalTransfer
    {
        return DB::transaction(function () use ($transfer, $user, $status, $notes, $event, $verb) {
            $transfer = $this->lockPending($transfer);

            $transfer->forceFill([
                'status' => $status,
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
                'review_notes' => $notes,
            ])->save();

            $unit = $transfer->unit();
            $this->activity->record($unit, $event,
                "Ombi la kuhamisha {$unit->unitLabel()} \"{$unit->name}\" kwenda {$transfer->toParent()?->name} {$verb}.".($notes ? " Maelezo: {$notes}" : ''),
                ['status' => TransferStatus::Pending->value], ['status' => $status->value], $transfer);

            return $transfer;
        });
    }

    private function lockPending(OrganizationalTransfer $transfer): OrganizationalTransfer
    {
        $locked = OrganizationalTransfer::query()->whereKey($transfer->getKey())->lockForUpdate()->firstOrFail();

        if (! $locked->isPending()) {
            throw new OrganizationException('Ombi hili la uhamisho tayari limeshughulikiwa.');
        }

        return $locked;
    }
}
