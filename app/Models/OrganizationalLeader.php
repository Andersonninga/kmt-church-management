<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrganizationalLeader extends Model
{
    use HasFactory, SoftDeletes;

    public const LEVEL_NATIONAL = 'national';
    public const LEVEL_DIOCESE = 'diocese';
    public const LEVEL_JIMBO = 'jimbo';
    public const LEVEL_TAWI = 'tawi';

    public const LEVELS = [
        self::LEVEL_NATIONAL => 'KMT Baraza Kuu (Taifa)',
        self::LEVEL_DIOCESE => 'Dayosisi',
        self::LEVEL_JIMBO => 'Jimbo',
        self::LEVEL_TAWI => 'Tawi',
    ];

    protected $fillable = [
        'level',
        'leaderable_type',
        'leaderable_id',
        'full_name',
        'title',
        'department',
        'gender',
        'phone',
        'email',
        'term_start',
        'term_end',
        'is_active',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'term_start' => 'date',
            'term_end' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function leaderable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function levelLabel(): string
    {
        return self::LEVELS[$this->level] ?? $this->level;
    }

    public function unitName(): string
    {
        if ($this->level === self::LEVEL_NATIONAL) {
            return 'KMT Baraza Kuu';
        }

        return $this->leaderable?->name ?? '—';
    }

    public function unitUrl(): ?string
    {
        if ($this->level === self::LEVEL_NATIONAL || ! $this->leaderable) {
            return null;
        }

        return match ($this->level) {
            self::LEVEL_DIOCESE => route('dioceses.show', $this->leaderable_id),
            self::LEVEL_JIMBO => route('majimbo.show', $this->leaderable_id),
            self::LEVEL_TAWI => route('tawis.show', $this->leaderable_id),
            default => null,
        };
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isNational()) {
            return $query;
        }

        return match ($user->role) {
            UserRole::DioceseAdmin => $query->where(function (Builder $w) use ($user) {
                $w->where(fn (Builder $q) => $q->where('level', self::LEVEL_DIOCESE)->where('leaderable_id', $user->diocese_id ?? 0))
                    ->orWhere(fn (Builder $q) => $q->where('level', self::LEVEL_JIMBO)
                        ->whereIn('leaderable_id', Jimbo::query()->where('diocese_id', $user->diocese_id ?? 0)->select('id')))
                    ->orWhere(fn (Builder $q) => $q->where('level', self::LEVEL_TAWI)
                        ->whereIn('leaderable_id', Tawi::query()->inDiocese($user->diocese_id ?? 0)->select('id')));
            }),
            UserRole::JimboAdmin => $query->where(function (Builder $w) use ($user) {
                $w->where(fn (Builder $q) => $q->where('level', self::LEVEL_JIMBO)->where('leaderable_id', $user->jimbo_id ?? 0))
                    ->orWhere(fn (Builder $q) => $q->where('level', self::LEVEL_TAWI)
                        ->whereIn('leaderable_id', Tawi::query()->where('jimbo_id', $user->jimbo_id ?? 0)->select('id')));
            }),
            UserRole::TawiAdmin => $query->where('level', self::LEVEL_TAWI)
                ->where('leaderable_id', $user->tawi_id ?? 0),
            default => $query->whereRaw('1 = 0'),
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
            foreach (['full_name', 'title', 'department', 'phone', 'email'] as $col) {
                $w->orWhere($col, 'like', $like);
            }
        });
    }
}
