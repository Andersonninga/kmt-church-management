<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'first_name', 'middle_name', 'last_name', 'gender',
        'date_of_birth', 'phone', 'joined_on', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'joined_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function tawi(): BelongsTo
    {
        return $this->belongsTo(Tawi::class)->withTrashed();
    }

    public function jimbo(): BelongsTo
    {
        return $this->belongsTo(Jimbo::class)->withTrashed();
    }

    public function resolvedJimbo(): ?Jimbo
    {
        return $this->tawi?->jimbo ?? $this->jimbo;
    }

    public function unitName(): string
    {
        return $this->tawi?->name ?? ($this->jimbo?->name ? 'Jimbo: '.$this->jimbo->name : '—');
    }

    public function fullName(): string
    {
        return trim(implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name])));
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isNational()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->whereHas('tawi', fn (Builder $t) => $t->visibleTo($user))
                ->orWhere(fn (Builder $j) => $j->whereNull('tawi_id')->whereHas('jimbo', fn (Builder $jb) => $jb->visibleTo($user)));
        });
    }
}
