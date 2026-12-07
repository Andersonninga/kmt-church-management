<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Concerns\IsOrganizationalUnit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Dayosisi - level 2 of the hierarchy (KMT Baraza Kuu → DAYOSISI → Jimbo → Tawi).
 */
class Diocese extends Model
{
    use HasFactory, IsOrganizationalUnit, SoftDeletes;

    protected $table = 'dioceses';

    // Common attributes are merged in by IsOrganizationalUnit.
    protected $fillable = [];

    public function unitType(): string
    {
        return 'diocese';
    }

    public function unitLabel(): string
    {
        return 'Dayosisi';
    }

    public function lineage(): array
    {
        return ['diocese_id' => $this->getKey(), 'jimbo_id' => null];
    }

    public function majimbo(): HasMany
    {
        return $this->hasMany(Jimbo::class, 'diocese_id');
    }

    public function tawis(): HasManyThrough
    {
        return $this->hasManyThrough(Tawi::class, Jimbo::class, 'diocese_id', 'jimbo_id');
    }

    public function administrators(): HasMany
    {
        return $this->hasMany(User::class, 'diocese_id');
    }

    /**
     * Dioceses the user may see in lists, selectors and the organizational tree.
     * Lower-level administrators see their parent Diocese for context only.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            UserRole::SuperAdmin, UserRole::NationalAdmin => $query,
            UserRole::DioceseAdmin => $query->whereKey($user->diocese_id ?? 0),
            UserRole::JimboAdmin => $query->whereHas('majimbo', fn (Builder $q) => $q->whereKey($user->jimbo_id ?? 0)),
            UserRole::TawiAdmin => $query->whereHas('tawis', fn (Builder $q) => $q->whereKey($user->tawi_id ?? 0)),
        };
    }
}
