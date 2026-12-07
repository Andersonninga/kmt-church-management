<?php

namespace App\Models;

use App\Enums\TransferStatus;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrganizationalTransfer extends Model
{
    public const TYPE_JIMBO = 'jimbo';
    public const TYPE_TAWI = 'tawi';

    protected $fillable = [
        'unit_type', 'jimbo_id', 'tawi_id',
        'from_diocese_id', 'to_diocese_id', 'from_jimbo_id', 'to_jimbo_id',
        'reason', 'requested_by', 'requested_at',
        'status', 'reviewed_by', 'reviewed_at', 'review_notes', 'transferred_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => TransferStatus::class,
            'requested_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'transferred_at' => 'datetime',
        ];
    }

    // ------------------------------------------------------------------ relations

    public function jimbo(): BelongsTo
    {
        return $this->belongsTo(Jimbo::class, 'jimbo_id')->withTrashed();
    }

    public function tawi(): BelongsTo
    {
        return $this->belongsTo(Tawi::class, 'tawi_id')->withTrashed();
    }

    public function fromDiocese(): BelongsTo
    {
        return $this->belongsTo(Diocese::class, 'from_diocese_id')->withTrashed();
    }

    public function toDiocese(): BelongsTo
    {
        return $this->belongsTo(Diocese::class, 'to_diocese_id')->withTrashed();
    }

    public function fromJimbo(): BelongsTo
    {
        return $this->belongsTo(Jimbo::class, 'from_jimbo_id')->withTrashed();
    }

    public function toJimbo(): BelongsTo
    {
        return $this->belongsTo(Jimbo::class, 'to_jimbo_id')->withTrashed();
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function historyEntries(): HasMany
    {
        return $this->hasMany(OrganizationalHistory::class, 'transfer_id');
    }

    // ------------------------------------------------------------------ helpers

    public function isPending(): bool
    {
        return $this->status === TransferStatus::Pending;
    }

    public function isJimboTransfer(): bool
    {
        return $this->unit_type === self::TYPE_JIMBO;
    }

    /** The unit being transferred (Jimbo or Tawi). */
    public function unit(): ?Model
    {
        return $this->isJimboTransfer() ? $this->jimbo : $this->tawi;
    }

    public function fromParent(): ?Model
    {
        return $this->isJimboTransfer() ? $this->fromDiocese : $this->fromJimbo;
    }

    public function toParent(): ?Model
    {
        return $this->isJimboTransfer() ? $this->toDiocese : $this->toJimbo;
    }

    public function isWithinOneDiocese(): bool
    {
        return User::sameId($this->from_diocese_id, $this->to_diocese_id);
    }

    public function unitTypeLabel(): string
    {
        return $this->isJimboTransfer() ? 'Jimbo' : 'Tawi';
    }

    // ------------------------------------------------------------------ scopes

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', TransferStatus::Pending->value);
    }

    public function scopeForUnit(Builder $query, Model $unit): Builder
    {
        return $unit instanceof Jimbo
            ? $query->where('unit_type', self::TYPE_JIMBO)->where('jimbo_id', $unit->getKey())
            : $query->where('unit_type', self::TYPE_TAWI)->where('tawi_id', $unit->getKey());
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            UserRole::SuperAdmin, UserRole::NationalAdmin => $query,
            UserRole::DioceseAdmin => $query->where(fn (Builder $q) => $q
                ->where('from_diocese_id', $user->diocese_id ?? 0)
                ->orWhere('to_diocese_id', $user->diocese_id ?? 0)),
            UserRole::JimboAdmin => $query->where(fn (Builder $q) => $q
                ->where('jimbo_id', $user->jimbo_id ?? 0)
                ->orWhere('from_jimbo_id', $user->jimbo_id ?? 0)
                ->orWhere('to_jimbo_id', $user->jimbo_id ?? 0)),
            UserRole::TawiAdmin => $query->where('tawi_id', $user->tawi_id ?? 0),
        };
    }
}
