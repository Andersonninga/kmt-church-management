<?php

namespace App\Models\Concerns;

use App\Models\ChurchService;
use App\Models\OrganizationalDepartment;
use App\Models\OrganizationalHistory;
use App\Models\OrganizationalLeader;
use App\Models\OrganizationalProject;
use App\Models\OrganizationalRegistrationDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Arr;

/**
 * Shared behaviour of the three organizational levels below KMT Baraza Kuu:
 * Diocese (Dayosisi), Jimbo and Tawi.
 */
trait IsOrganizationalUnit
{
    /** Short machine type used in routes, morph map and logs: diocese|jimbo|tawi */
    abstract public function unitType(): string;

    /** Human (Swahili) label of the level, e.g. "Dayosisi". */
    abstract public function unitLabel(): string;

    /**
     * Current organizational lineage of this unit.
     *
     * @return array{diocese_id: int|null, jimbo_id: int|null}
     */
    abstract public function lineage(): array;

    public function initializeIsOrganizationalUnit(): void
    {
        $this->mergeFillable([
            'name', 'location', 'region', 'district', 'physical_address', 'postal_address',
            'phone', 'email', 'latitude', 'longitude',
            'leader_name', 'leader_title', 'leader_phone', 'leader_email',
            'registration_date',
        ]);

        $this->mergeCasts([
            'is_active' => 'boolean',
            'registration_date' => 'date',
            'status_changed_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ]);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(OrganizationalRegistrationDocument::class, 'documentable');
    }

    public function leaders(): MorphMany
    {
        return $this->morphMany(OrganizationalLeader::class, 'leaderable');
    }

    public function departments(): MorphMany
    {
        return $this->morphMany(OrganizationalDepartment::class, 'departmentable');
    }

    public function projects(): MorphMany
    {
        return $this->morphMany(OrganizationalProject::class, 'projectable');
    }

    public function services(): MorphMany
    {
        return $this->morphMany(ChurchService::class, 'serviceable');
    }

    public function historyEntries(): MorphMany
    {
        return $this->morphMany(OrganizationalHistory::class, 'historable');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('is_active'), true);
    }

    public function scopeInactive(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('is_active'), false);
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return match ($status) {
            'active' => $query->where($this->qualifyColumn('is_active'), true),
            'inactive' => $query->where($this->qualifyColumn('is_active'), false),
            default => $query,
        };
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        return $query->where(function (Builder $w) use ($like) {
            foreach (['name', 'code', 'region', 'district', 'leader_name'] as $column) {
                $w->orWhere($this->qualifyColumn($column), 'like', $like);
            }
        });
    }

    /** Snapshot of the business attributes, used for history/audit records. */
    public function auditSnapshot(): array
    {
        return Arr::only($this->getAttributes(), array_merge(
            $this->getFillable(),
            ['code', 'diocese_id', 'jimbo_id', 'is_active']
        ));
    }

    public function displayName(): string
    {
        return "{$this->name} ({$this->code})";
    }
}
