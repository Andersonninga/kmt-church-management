<?php

namespace App\Services;

use App\Models\OrganizationalHistory;
use App\Models\OrganizationalTransfer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Single entry point for recording an organizational change: writes the
 * immutable organizational history AND the system audit log.
 */
class OrganizationActivity
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    /**
     * @param  array{diocese_id: int|null, jimbo_id: int|null}|null  $lineage
     *         Organizational context at the time of the event (defaults to current).
     */
    public function record(
        Model $unit,
        string $event,
        string $description,
        array $old = [],
        array $new = [],
        ?OrganizationalTransfer $transfer = null,
        ?array $lineage = null,
    ): OrganizationalHistory {
        $lineage ??= $unit->lineage();

        $entry = OrganizationalHistory::create([
            'historable_type' => $unit->getMorphClass(),
            'historable_id' => $unit->getKey(),
            'event' => $event,
            'description' => Str::limit($description, 495),
            'old_values' => $old === [] ? null : $old,
            'new_values' => $new === [] ? null : $new,
            'diocese_id' => $lineage['diocese_id'] ?? null,
            'jimbo_id' => $lineage['jimbo_id'] ?? null,
            'transfer_id' => $transfer?->getKey(),
            'user_id' => Auth::id(),
            'ip_address' => app()->runningInConsole() && ! app()->runningUnitTests() ? null : request()->ip(),
        ]);

        $this->audit->log($unit->unitType().'.'.$event, $unit, $description, $old, $new);

        return $entry;
    }
}
