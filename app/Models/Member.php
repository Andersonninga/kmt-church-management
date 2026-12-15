<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use SoftDeletes;

    public const ORIGINS = [
        'from_another_jimbo' => 'Kutoka Jimbo lingine',
        'welcomed_other_church' => 'Anakaribishwa kutoka kanisa lingine',
        'from_other_religion' => 'Ametoka Dini nyingine',
        'baptized' => 'Amebatizwa',
        'visitor' => 'Mgeni',
        'other' => 'Nyingineyo',
    ];

    public const EMPLOYMENT_STATUSES = [
        'employed' => 'Ameajiriwa',
        'self_employed' => 'Amejiajiri',
        'unemployed' => 'Hajaajiriwa',
        'student' => 'Mwanafunzi',
        'retired' => 'Mstaafu',
        'other' => 'Nyingineyo',
    ];

    protected $fillable = [
        'first_name', 'middle_name', 'last_name', 'gender',
        'date_of_birth', 'phone', 'joined_on',
        'membership_origin', 'membership_origin_other', 'skills', 'employment_status',
        'is_active',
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

    public function originLabel(): string
    {
        if (! $this->membership_origin) {
            return '—';
        }

        if ($this->membership_origin === 'other' && $this->membership_origin_other) {
            return 'Nyingineyo: '.$this->membership_origin_other;
        }

        $label = self::ORIGINS[$this->membership_origin] ?? $this->membership_origin;

        return $this->membership_origin_other ? "{$label} ({$this->membership_origin_other})" : $label;
    }

    public function employmentLabel(): string
    {
        return $this->employment_status
            ? (self::EMPLOYMENT_STATUSES[$this->employment_status] ?? $this->employment_status)
            : '—';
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
