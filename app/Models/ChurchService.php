<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChurchService extends Model
{
    use SoftDeletes;

    public const LEVEL_JIMBO = 'jimbo';
    public const LEVEL_TAWI = 'tawi';

    public const LEVELS = [
        self::LEVEL_TAWI => 'Tawi',
        self::LEVEL_JIMBO => 'Jimbo',
    ];

    public const COMMON_NAMES = [
        'Ibada ya Jumapili',
        'Ibada ya Kwanza',
        'Ibada ya Pili',
        'Ibada ya Katikati ya Wiki',
        'Ibada ya Vijana',
        'Ibada ya Kina Mama',
        'Ibada ya Shukrani',
        'Ibada ya Muungano wa Jimbo',
    ];

    protected $fillable = [
        'level',
        'serviceable_type',
        'serviceable_id',
        'service_date',
        'service_name',
        'preacher',
        'first_reading',
        'second_reading',
        'sermon',
        'scripture_reading',
        'attendance_adults',
        'attendance_men',
        'attendance_women',
        'attendance_youth',
        'attendance_children',
        'attendance_total',
        'announcements',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'attendance_adults' => 'integer',
            'attendance_men' => 'integer',
            'attendance_women' => 'integer',
            'attendance_youth' => 'integer',
            'attendance_children' => 'integer',
            'attendance_total' => 'integer',
        ];
    }

    public function serviceable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    public function offerings(): HasMany
    {
        return $this->hasMany(ServiceOffering::class, 'church_service_id');
    }

    public function people(): HasMany
    {
        return $this->hasMany(ChurchServicePerson::class, 'church_service_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ChurchServicePhoto::class, 'church_service_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function levelLabel(): string
    {
        return self::LEVELS[$this->level] ?? $this->level;
    }

    public function unitName(): string
    {
        return $this->serviceable?->name ?? '—';
    }

    public function unitUrl(): ?string
    {
        if (! $this->serviceable) {
            return null;
        }

        return match ($this->level) {
            self::LEVEL_JIMBO => route('majimbo.show', $this->serviceable_id),
            self::LEVEL_TAWI => route('tawis.show', $this->serviceable_id),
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
                $w->where(fn (Builder $q) => $q->where('level', self::LEVEL_JIMBO)
                    ->whereIn('serviceable_id', Jimbo::query()->where('diocese_id', $user->diocese_id ?? 0)->select('id')))
                    ->orWhere(fn (Builder $q) => $q->where('level', self::LEVEL_TAWI)
                        ->whereIn('serviceable_id', Tawi::query()->inDiocese($user->diocese_id ?? 0)->select('id')));
            }),
            UserRole::JimboAdmin => $query->where(function (Builder $w) use ($user) {
                $w->where(fn (Builder $q) => $q->where('level', self::LEVEL_JIMBO)->where('serviceable_id', $user->jimbo_id ?? 0))
                    ->orWhere(fn (Builder $q) => $q->where('level', self::LEVEL_TAWI)
                        ->whereIn('serviceable_id', Tawi::query()->where('jimbo_id', $user->jimbo_id ?? 0)->select('id')));
            }),
            UserRole::TawiAdmin => $query->where('level', self::LEVEL_TAWI)
                ->where('serviceable_id', $user->tawi_id ?? 0),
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
            foreach (['service_name', 'preacher', 'scripture_reading', 'announcements'] as $col) {
                $w->orWhere($col, 'like', $like);
            }
        });
    }
}
