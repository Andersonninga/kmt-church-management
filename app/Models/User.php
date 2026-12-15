<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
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
        'name', 'title', 'email', 'google_id', 'email_verified_at', 'phone', 'password', 'has_custom_password', 'role',
        'diocese_id', 'jimbo_id', 'tawi_id', 'is_active',
        'deactivation_reason', 'status_changed_at', 'status_changed_by',
        'approval_status', 'approval_decided_at', 'approval_decided_by', 'approval_note',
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
            'status_changed_at' => 'datetime',
            'approval_status' => ApprovalStatus::class,
            'approval_decided_at' => 'datetime',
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

    /** The administrator who approved or rejected this account. */
    public function approvalDecidedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'approval_decided_by');
    }

    /** The administrator who last activated or deactivated this account. */
    public function statusChangedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'status_changed_by');
    }

    // ------------------------------------------------------------------ approval

    public function isPendingApproval(): bool
    {
        return $this->approval_status === ApprovalStatus::Pending;
    }

    public function isApproved(): bool
    {
        return $this->approval_status === ApprovalStatus::Approved;
    }

    public function isRejected(): bool
    {
        return $this->approval_status === ApprovalStatus::Rejected;
    }

    /** Approved AND not suspended — the only state allowed to sign in. */
    public function canSignIn(): bool
    {
        return $this->is_active && $this->isApproved();
    }

    public function scopeAwaitingApproval(Builder $query): Builder
    {
        return $query->where('approval_status', ApprovalStatus::Pending->value);
    }

    /**
     * Active administrators allowed to approve (or reject) this account —
     * the exact inverse of canAssign(): national admins always, plus the
     * admins of the units above the one being requested.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, self>
     */
    public static function approversFor(self $applicant): \Illuminate\Database\Eloquent\Collection
    {
        $nationalRoles = [UserRole::SuperAdmin->value, UserRole::NationalAdmin->value];

        $query = self::query()
            ->where('is_active', true)
            ->where('approval_status', ApprovalStatus::Approved->value)
            ->whereKeyNot($applicant->getKey());

        return $query->where(function (Builder $w) use ($applicant, $nationalRoles) {
            $w->whereIn('role', $nationalRoles);

            $tawi = $applicant->role === UserRole::TawiAdmin ? $applicant->tawi()->with('jimbo')->first() : null;

            $dioceseId = match ($applicant->role) {
                UserRole::JimboAdmin => $applicant->jimbo?->diocese_id,
                UserRole::TawiAdmin => $tawi?->jimbo?->diocese_id,
                default => null,
            };

            if ($dioceseId !== null) {
                $w->orWhere(fn (Builder $q) => $q->where('role', UserRole::DioceseAdmin->value)
                    ->where('diocese_id', $dioceseId));
            }

            if ($tawi?->jimbo_id !== null) {
                $w->orWhere(fn (Builder $q) => $q->where('role', UserRole::JimboAdmin->value)
                    ->where('jimbo_id', $tawi->jimbo_id));
            }
        })->get();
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
            UserRole::NationalAdmin => [UserRole::NationalAdmin, UserRole::DioceseAdmin, UserRole::JimboAdmin, UserRole::TawiAdmin],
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

    /**
     * The level whose records this user may create/edit/delete
     * ('national', 'diocese', 'jimbo', 'tawi'). Higher levels only VIEW
     * records of lower levels.
     */
    public function ownLevel(): string
    {
        return match ($this->role) {
            UserRole::DioceseAdmin => 'diocese',
            UserRole::JimboAdmin => 'jimbo',
            UserRole::TawiAdmin => 'tawi',
            default => 'national',
        };
    }

    /**
     * Does this user OWN the unit (i.e. is an admin of exactly that unit)?
     * A null unit means KMT Baraza Kuu (national) level.
     */
    public function ownsUnit(?Model $unit): bool
    {
        if ($unit === null) {
            return $this->isNational();
        }

        return match (true) {
            $unit instanceof Diocese => $this->role === UserRole::DioceseAdmin && self::sameId($this->diocese_id, $unit->getKey()),
            $unit instanceof Jimbo => $this->role === UserRole::JimboAdmin && self::sameId($this->jimbo_id, $unit->getKey()),
            $unit instanceof Tawi => $this->role === UserRole::TawiAdmin && self::sameId($this->tawi_id, $unit->getKey()),
            default => false,
        };
    }

    /** Jimbo/Tawi admins are the only ones who record members, finances and services. */
    public function recordsForOwnUnit(): bool
    {
        return in_array($this->role, [UserRole::JimboAdmin, UserRole::TawiAdmin], true);
    }

    public function isSameUnitLevel(User $other): bool
    {
        if ($this->isNational() && $other->isNational()) {
            return true;
        }

        return match ($this->role) {
            UserRole::DioceseAdmin => $other->role === UserRole::DioceseAdmin && self::sameId($this->diocese_id, $other->diocese_id),
            UserRole::JimboAdmin => $other->role === UserRole::JimboAdmin && self::sameId($this->jimbo_id, $other->jimbo_id),
            UserRole::TawiAdmin => $other->role === UserRole::TawiAdmin && self::sameId($this->tawi_id, $other->tawi_id),
            default => false,
        };
    }

    public function canDeleteUser(User $target): bool
    {
        if ($target->is($this)) {
            return false;
        }

        if ($target->isSuperAdmin() && ! $this->isSuperAdmin()) {
            return false;
        }

        return $this->isSameUnitLevel($target);
    }

    public function scopeManageableBy(Builder $query, User $manager): Builder
    {
        $nationalRoles = [UserRole::NationalAdmin->value, UserRole::DioceseAdmin->value, UserRole::JimboAdmin->value, UserRole::TawiAdmin->value];

        return match ($manager->role) {
            UserRole::SuperAdmin => $query,
            UserRole::NationalAdmin => $query->whereIn('role', $nationalRoles),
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

    public function scopeVisibleInUsersList(Builder $query, User $manager): Builder
    {
        $nationalRoles = [UserRole::NationalAdmin->value, UserRole::DioceseAdmin->value, UserRole::JimboAdmin->value, UserRole::TawiAdmin->value];

        return match ($manager->role) {
            UserRole::SuperAdmin => $query,
            UserRole::NationalAdmin => $query->whereIn('role', $nationalRoles),
            UserRole::DioceseAdmin => $query->where(function (Builder $w) use ($manager) {
                $w->where(fn (Builder $q) => $q->where('role', UserRole::DioceseAdmin->value)
                    ->where('diocese_id', $manager->diocese_id ?? 0))
                    ->orWhere(fn (Builder $q) => $q->where('role', UserRole::JimboAdmin->value)
                        ->whereHas('jimbo', fn (Builder $j) => $j->where('majimbo.diocese_id', $manager->diocese_id ?? 0)))
                    ->orWhere(fn (Builder $q) => $q->where('role', UserRole::TawiAdmin->value)
                        ->whereHas('tawi.jimbo', fn (Builder $j) => $j->where('majimbo.diocese_id', $manager->diocese_id ?? 0)));
            }),
            UserRole::JimboAdmin => $query->where(function (Builder $w) use ($manager) {
                $w->where(fn (Builder $q) => $q->where('role', UserRole::JimboAdmin->value)
                    ->where('jimbo_id', $manager->jimbo_id ?? 0))
                    ->orWhere(fn (Builder $q) => $q->where('role', UserRole::TawiAdmin->value)
                        ->whereHas('tawi', fn (Builder $t) => $t->where('tawis.jimbo_id', $manager->jimbo_id ?? 0)));
            }),
            UserRole::TawiAdmin => $query->where('role', UserRole::TawiAdmin->value)
                ->where('tawi_id', $manager->tawi_id ?? 0),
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
