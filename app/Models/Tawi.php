<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Concerns\IsOrganizationalUnit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Tawi (church branch) - level 4. Always belongs to exactly one Jimbo,
 * and through it to exactly one Diocese.
 */
class Tawi extends Model
{
    use HasFactory, IsOrganizationalUnit, SoftDeletes;

    protected $table = 'tawis';

    protected $fillable = [];

    public function unitType(): string
    {
        return 'tawi';
    }

    public function unitLabel(): string
    {
        return 'Tawi';
    }

    public function lineage(): array
    {
        // Always read the Diocese fresh from the database: it is derived from
        // the (possibly just transferred) parent Jimbo.
        $dioceseId = Jimbo::withTrashed()->whereKey($this->jimbo_id)->value('diocese_id');

        return ['diocese_id' => $dioceseId, 'jimbo_id' => $this->jimbo_id];
    }

    public function jimbo(): BelongsTo
    {
        return $this->belongsTo(Jimbo::class, 'jimbo_id')->withTrashed();
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class, 'tawi_id');
    }

    public function financialTransactions(): HasMany
    {
        return $this->hasMany(FinancialTransaction::class, 'tawi_id');
    }

    public function administrators(): HasMany
    {
        return $this->hasMany(User::class, 'tawi_id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            UserRole::SuperAdmin, UserRole::NationalAdmin => $query,
            UserRole::DioceseAdmin => $query->whereHas('jimbo', fn (Builder $q) => $q->where('majimbo.diocese_id', $user->diocese_id ?? 0)),
            UserRole::JimboAdmin => $query->where($this->qualifyColumn('jimbo_id'), $user->jimbo_id ?? 0),
            UserRole::TawiAdmin => $query->whereKey($user->tawi_id ?? 0),
        };
    }

    public function scopeInDiocese(Builder $query, int|string|null $dioceseId): Builder
    {
        if (! $dioceseId) {
            return $query;
        }

        return $query->whereHas('jimbo', fn (Builder $q) => $q->where('majimbo.diocese_id', $dioceseId));
    }
}
