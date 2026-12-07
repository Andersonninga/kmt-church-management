<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Concerns\IsOrganizationalUnit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Jimbo - level 3. Always belongs to exactly one Diocese.
 */
class Jimbo extends Model
{
    use HasFactory, IsOrganizationalUnit, SoftDeletes;

    protected $table = 'majimbo';

    protected $fillable = [];

    public function unitType(): string
    {
        return 'jimbo';
    }

    public function unitLabel(): string
    {
        return 'Jimbo';
    }

    public function lineage(): array
    {
        return ['diocese_id' => $this->diocese_id, 'jimbo_id' => $this->getKey()];
    }

    public function diocese(): BelongsTo
    {
        return $this->belongsTo(Diocese::class, 'diocese_id')->withTrashed();
    }

    public function tawis(): HasMany
    {
        return $this->hasMany(Tawi::class, 'jimbo_id');
    }

    public function members(): HasManyThrough
    {
        return $this->hasManyThrough(Member::class, Tawi::class, 'jimbo_id', 'tawi_id');
    }

    public function directMembers(): HasMany
    {
        return $this->hasMany(Member::class, 'jimbo_id')->whereNull('tawi_id');
    }

    public function directFinancialTransactions(): HasMany
    {
        return $this->hasMany(FinancialTransaction::class, 'jimbo_id')->whereNull('tawi_id');
    }

    public function administrators(): HasMany
    {
        return $this->hasMany(User::class, 'jimbo_id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            UserRole::SuperAdmin, UserRole::NationalAdmin => $query,
            UserRole::DioceseAdmin => $query->where($this->qualifyColumn('diocese_id'), $user->diocese_id ?? 0),
            UserRole::JimboAdmin => $query->whereKey($user->jimbo_id ?? 0),
            UserRole::TawiAdmin => $query->whereHas('tawis', fn (Builder $q) => $q->whereKey($user->tawi_id ?? 0)),
        };
    }
}
