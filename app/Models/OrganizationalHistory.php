<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * Append-only organizational history. Records are never updated or deleted.
 */
class OrganizationalHistory extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'organizational_history';

    protected $fillable = [
        'historable_type', 'historable_id', 'event', 'description',
        'old_values', 'new_values', 'diocese_id', 'jimbo_id', 'transfer_id',
        'user_id', 'ip_address',
    ];

    public const EVENT_LABELS = [
        'registered' => 'Usajili',
        'updated' => 'Marekebisho',
        'activated' => 'Imewashwa',
        'deactivated' => 'Imezimwa',
        'document_uploaded' => 'Hati Imepakiwa',
        'document_removed' => 'Hati Imeondolewa',
        'transfer_requested' => 'Ombi la Uhamisho',
        'transfer_rejected' => 'Uhamisho Umekataliwa',
        'transfer_cancelled' => 'Uhamisho Umesitishwa',
        'transferred_out' => 'Imehamishwa Kutoka',
        'transferred_in' => 'Imehamishiwa',
        'parent_transferred' => 'Mzazi Amehamishwa',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Organizational history is immutable.'));
        static::deleting(fn () => throw new LogicException('Organizational history is immutable.'));
    }

    public function historable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transfer(): BelongsTo
    {
        return $this->belongsTo(OrganizationalTransfer::class, 'transfer_id');
    }

    public function eventLabel(): string
    {
        return self::EVENT_LABELS[$this->event] ?? $this->event;
    }

    /**
     * History relevant to a unit: for a Diocese or Jimbo this includes events of
     * every unit that was below it at the time of the event.
     */
    public function scopeForUnit(Builder $query, Model $unit): Builder
    {
        return match (true) {
            $unit instanceof Diocese => $query->where('diocese_id', $unit->getKey()),
            $unit instanceof Jimbo => $query->where('jimbo_id', $unit->getKey()),
            default => $query->where('historable_type', $unit->getMorphClass())
                ->where('historable_id', $unit->getKey()),
        };
    }
}
