<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Every administrator has one role and (except national roles) is assigned to
 * exactly one organizational unit matching that role. Parent units are derived
 * through relationships, never stored redundantly.
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'google_id', 'email_verified_at', 'phone', 'password', 'has_custom_password', 'role',
        'diocese_id', 'jimbo_id', 'tawi_id', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'has_custom_password' => 'boolean',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    // ------------------------------------------------------------------ relations

    public function diocese(): BelongsTo
    {
        return $this->belongsTo(Diocese::class, 'diocese_id');
    }

    public function jimbo(): BelongsTo
    {
        return $this->belongsTo(Jimbo::class, 'jimbo_id');
    }

    public function tawi(): BelongsTo
    {
        return $this->belongsTo(Tawi::class, 'tawi_id');
    }

    // ------------------------------------------------------------------ role helpers

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    public function isNational(): bool
    {
        return $this->role?->isNational() ?? false;
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /** The organizational unit this user is assigned to (null for national roles). */
    public function assignedUnit(): ?Model
    {
        return match ($this->role) {
            UserRole::DioceseAdmin => $this->diocese,
            UserRole::JimboAdmin => $this->jimbo,
            UserRole::TawiAdmin => $this->tawi,
            default => null,
        };
    }

    public function assignmentLabel(): string
    {
        $unit = $this->assignedUnit();

        return $unit ? $unit->unitLabel().': '.$unit->name : 'KMT Baraza Kuu (Taifa)';
    }

    // ------------------------------------------------------------------ administrative scope
    // "covers" = the unit lies inside this user's administrative scope
    // (the user's own unit or anything below it).

    public function coversDiocese(Diocese $diocese): bool
    {
        return $this->isNational()
            || ($this->role === UserRole::DioceseAdmin && self::sameId($this->diocese_id, $diocese->id));
    }

    public function coversJimbo(Jimbo $jimbo): bool
    {
        return $this->isNational()
            || ($this->role === UserRole::DioceseAdmin && self::sameId($this->diocese_id, $jimbo->diocese_id))
            || ($this->role === UserRole::JimboAdmin && self::sameId($this->jimbo_id, $jimbo->id));
    }

    public function coversTawi(Tawi $tawi): bool
    {
        if ($this->isNational()) {
            return true;
        }

        return match ($this->role) {
            UserRole::DioceseAdmin => self::sameId($this->diocese_id, $tawi->jimbo?->diocese_id),
            UserRole::JimboAdmin => self::sameId($this->jimbo_id, $tawi->jimbo_id),
            UserRole::TawiAdmin => self::sameId($this->tawi_id, $tawi->id),
            default => false,
        };
    }

    // ------------------------------------------------------------------ user management

    /** @return list<UserRole> roles this user is allowed to assign to others */
    public function assignableRoles(): array
    {
        return match ($this->role) {
            UserRole::SuperAdmin => UserRole::cases(),
            UserRole::NationalAdmin => [UserRole::DioceseAdmin, UserRole::JimboAdmin, UserRole::TawiAdmin],
            UserRole::DioceseAdmin => [UserRole::JimboAdmin, UserRole::TawiAdmin],
            UserRole::JimboAdmin => [UserRole::TawiAdmin],
            default => [],
        };
    }

    /** Can this user assign $role on $unit (backend scope validation)? */
    public function canAssign(UserRole $role, ?Model $unit): bool
    {
        if (! in_array($role, $this->assignableRoles(), true)) {
            return false;
        }

        return match ($role) {
            UserRole::SuperAdmin, UserRole::NationalAdmin => $unit === null,
            UserRole::DioceseAdmin => $unit instanceof Diocese && $this->coversDiocese($unit),
            UserRole::JimboAdmin => $unit instanceof Jimbo && $this->coversJimbo($unit),
            UserRole::TawiAdmin => $unit instanceof Tawi && $this->coversTawi($unit),
        };
    }

    public function canManageUser(User $target): bool
    {
        if ($target->is($this)) {
            return false; // nobody changes their own role/scope
        }

        return $this->canAssign($target->role, $target->assignedUnit());
    }

    public function scopeManageableBy(Builder $query, User $manager): Builder
    {
        $lowerRoles = [UserRole::DioceseAdmin->value, UserRole::JimboAdmin->value, UserRole::TawiAdmin->value];

        return match ($manager->role) {
            UserRole::SuperAdmin => $query,
            UserRole::NationalAdmin => $query->whereIn('role', $lowerRoles),
            UserRole::DioceseAdmin => $query->where(function (Builder $w) use ($manager) {
                $w->where(fn (Builder $q) => $q->where('role', UserRole::JimboAdmin->value)
                    ->whereHas('jimbo', fn (Builder $j) => $j->where('majimbo.diocese_id', $manager->diocese_id ?? 0)))
                    ->orWhere(fn (Builder $q) => $q->where('role', UserRole::TawiAdmin->value)
                        ->whereHas('tawi.jimbo', fn (Builder $j) => $j->where('majimbo.diocese_id', $manager->diocese_id ?? 0)));
            }),
            UserRole::JimboAdmin => $query->where('role', UserRole::TawiAdmin->value)
                ->whereHas('tawi', fn (Builder $t) => $t->where('tawis.jimbo_id', $manager->jimbo_id ?? 0)),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public static function sameId(mixed $a, mixed $b): bool
    {
        return $a !== null && $b !== null && (int) $a === (int) $b;
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\KmtResetPasswordNotification($token));
    }
}
