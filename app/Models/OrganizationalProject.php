<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrganizationalProject extends Model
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

    public const STATUSES = [
        'planned' => 'Umepangwa (Planned)',
        'active' => 'Unaendelea (Active)',
        'completed' => 'Umekamilika (Completed)',
        'suspended' => 'Umesimamishwa (Suspended)',
    ];

    public const CATEGORIES = [
        'Ujenzi na Miundombinu',
        'Kilimo na Mifugo',
        'Elimu na Shule',
        'Afya na Zahanati',
        'Biashara na Uwekezaji',
        'Huduma za Jamii',
        'Uinjilisti',
    ];

    protected $fillable = [
        'level',
        'projectable_type',
        'projectable_id',
        'department_id',
        'name',
        'code',
        'category',
        'description',
        'start_date',
        'end_date',
        'budget',
        'status',
        'manager_name',
        'manager_phone',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'budget' => 'decimal:2',
        ];
    }

    public function projectable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(OrganizationalDepartment::class, 'department_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ProjectActivity::class, 'project_id')->latest('activity_date')->latest('id');
    }

    public function revenues(): HasMany
    {
        return $this->hasMany(ProjectRevenue::class, 'project_id')->latest('received_date')->latest('id');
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

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function unitName(): string
    {
        if ($this->level === self::LEVEL_NATIONAL) {
            return 'KMT Baraza Kuu';
        }

        return $this->projectable?->name ?? '—';
    }

    public function unitUrl(): ?string
    {
        if ($this->level === self::LEVEL_NATIONAL || ! $this->projectable) {
            return null;
        }

        return match ($this->level) {
            self::LEVEL_DIOCESE => route('dioceses.show', $this->projectable_id),
            self::LEVEL_JIMBO => route('majimbo.show', $this->projectable_id),
            self::LEVEL_TAWI => route('tawis.show', $this->projectable_id),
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
                $w->where(fn (Builder $q) => $q->where('level', self::LEVEL_DIOCESE)->where('projectable_id', $user->diocese_id ?? 0))
                    ->orWhere(fn (Builder $q) => $q->where('level', self::LEVEL_JIMBO)
                        ->whereIn('projectable_id', Jimbo::query()->where('diocese_id', $user->diocese_id ?? 0)->select('id')))
                    ->orWhere(fn (Builder $q) => $q->where('level', self::LEVEL_TAWI)
                        ->whereIn('projectable_id', Tawi::query()->inDiocese($user->diocese_id ?? 0)->select('id')));
            }),
            UserRole::JimboAdmin => $query->where(function (Builder $w) use ($user) {
                $w->where(fn (Builder $q) => $q->where('level', self::LEVEL_JIMBO)->where('projectable_id', $user->jimbo_id ?? 0))
                    ->orWhere(fn (Builder $q) => $q->where('level', self::LEVEL_TAWI)
                        ->whereIn('projectable_id', Tawi::query()->where('jimbo_id', $user->jimbo_id ?? 0)->select('id')));
            }),
            UserRole::TawiAdmin => $query->where('level', self::LEVEL_TAWI)
                ->where('projectable_id', $user->tawi_id ?? 0),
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
            foreach (['name', 'code', 'category', 'manager_name', 'description'] as $col) {
                $w->orWhere($col, 'like', $like);
            }
        });
    }
}
