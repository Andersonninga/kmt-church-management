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

class OrganizationalDepartment extends Model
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

    public const COMMON_NAMES = [
        'Idara ya Vijana',
        'Idara ya Kina Mama',
        'Idara ya Wanaume',
        'Idara ya Kwaya na Muziki',
        'Idara ya Uinjilisti na Umisheni',
        'Idara ya Shule ya Jumapili (Watoto)',
        'Idara ya Elimu na Mafunzo',
        'Idara ya Afya na Huduma za Jamii',
        'Idara ya Fedha na Mipango',
        'Idara ya Ujenzi na Miradi',
    ];

    protected $fillable = [
        'level',
        'departmentable_type',
        'departmentable_id',
        'name',
        'code',
        'leader_name',
        'leader_phone',
        'leader_email',
        'description',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function departmentable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    public function projects(): HasMany
    {
        return $this->hasMany(OrganizationalProject::class, 'department_id');
    }

    public function leaders(): HasMany
    {
        return $this->hasMany(DepartmentLeader::class, 'department_id')->orderByDesc('is_active')->orderBy('full_name');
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

        return $this->departmentable?->name ?? '—';
    }

    public function unitUrl(): ?string
    {
        if ($this->level === self::LEVEL_NATIONAL || ! $this->departmentable) {
            return null;
        }

        return match ($this->level) {
            self::LEVEL_DIOCESE => route('dioceses.show', $this->departmentable_id),
            self::LEVEL_JIMBO => route('majimbo.show', $this->departmentable_id),
            self::LEVEL_TAWI => route('tawis.show', $this->departmentable_id),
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
                $w->where(fn (Builder $q) => $q->where('level', self::LEVEL_DIOCESE)->where('departmentable_id', $user->diocese_id ?? 0))
                    ->orWhere(fn (Builder $q) => $q->where('level', self::LEVEL_JIMBO)
                        ->whereIn('departmentable_id', Jimbo::query()->where('diocese_id', $user->diocese_id ?? 0)->select('id')))
                    ->orWhere(fn (Builder $q) => $q->where('level', self::LEVEL_TAWI)
                        ->whereIn('departmentable_id', Tawi::query()->inDiocese($user->diocese_id ?? 0)->select('id')));
            }),
            UserRole::JimboAdmin => $query->where(function (Builder $w) use ($user) {
                $w->where(fn (Builder $q) => $q->where('level', self::LEVEL_JIMBO)->where('departmentable_id', $user->jimbo_id ?? 0))
                    ->orWhere(fn (Builder $q) => $q->where('level', self::LEVEL_TAWI)
                        ->whereIn('departmentable_id', Tawi::query()->where('jimbo_id', $user->jimbo_id ?? 0)->select('id')));
            }),
            UserRole::TawiAdmin => $query->where('level', self::LEVEL_TAWI)
                ->where('departmentable_id', $user->tawi_id ?? 0),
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
            foreach (['name', 'code', 'leader_name', 'description'] as $col) {
                $w->orWhere($col, 'like', $like);
            }
        });
    }
}
