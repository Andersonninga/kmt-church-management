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
        'name', 'email', 'google_id', 'email_verified_at', 'phone', 'password', 'has_custom_password', 'role',
        'diocese_id', 'jimbo_id', 'tawi_id', 'is_active',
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
     * Who may approve a pending registration.
     *
     * The church's own rule: the leader of the very unit being joined, or a
     * leader above it, vouches for the newcomer — the Askofu for a Dayosisi,
     * the Mchungaji Kiongozi for a Jimbo or Tawi. KMT Baraza Kuu (Super Admin
     * and National Admin) may approve every level.
     *
     * This is deliberately wider than canManageUser(), which governs handing
     * out roles: a Jimbo leader cannot promote a peer, but can confirm that a
     * person applying to their own Jimbo really belongs there.
     */
    public function canApprove(self $applicant): bool
    {
        if ($applicant->is($this) || ! $this->canSignIn()) {
            return false;
        }

        if ($this->isNational()) {
            return true;
        }

        return match ($applicant->role) {
            // Only KMT Baraza Kuu decides on national accounts.
            UserRole::SuperAdmin, UserRole::NationalAdmin => false,

            UserRole::DioceseAdmin => $this->role === UserRole::DioceseAdmin
                && self::sameId($this->diocese_id, $applicant->diocese_id),

            UserRole::JimboAdmin => ($this->role === UserRole::JimboAdmin
                    && self::sameId($this->jimbo_id, $applicant->jimbo_id))
                || ($this->role === UserRole::DioceseAdmin
                    && self::sameId($this->diocese_id, $applicant->jimbo?->diocese_id)),

            UserRole::TawiAdmin => ($this->role === UserRole::TawiAdmin
                    && self::sameId($this->tawi_id, $applicant->tawi_id))
                || ($this->role === UserRole::JimboAdmin
                    && self::sameId($this->jimbo_id, $applicant->tawi?->jimbo_id))
                || ($this->role === UserRole::DioceseAdmin
                    && self::sameId($this->diocese_id, $applicant->tawi?->jimbo?->diocese_id)),

            default => false,
        };
    }

    /** Pending registrations this administrator is allowed to decide on. */
    public function scopeApprovableBy(Builder $query, self $actor): Builder
    {
        if ($actor->isNational()) {
            return $query;
        }

        $diocese = $actor->diocese_id ?? 0;
        $jimbo = $actor->jimbo_id ?? 0;
        $tawi = $actor->tawi_id ?? 0;

        return match ($actor->role) {
            UserRole::DioceseAdmin => $query->where(function (Builder $w) use ($diocese) {
                $w->where(fn (Builder $q) => $q->where('role', UserRole::DioceseAdmin->value)
                    ->where('diocese_id', $diocese))
                    ->orWhere(fn (Builder $q) => $q->where('role', UserRole::JimboAdmin->value)
                        ->whereHas('jimbo', fn (Builder $j) => $j->where('majimbo.diocese_id', $diocese)))
                    ->orWhere(fn (Builder $q) => $q->where('role', UserRole::TawiAdmin->value)
                        ->whereHas('tawi.jimbo', fn (Builder $j) => $j->where('majimbo.diocese_id', $diocese)));
            }),

            UserRole::JimboAdmin => $query->where(function (Builder $w) use ($jimbo) {
                $w->where(fn (Builder $q) => $q->where('role', UserRole::JimboAdmin->value)
                    ->where('jimbo_id', $jimbo))
                    ->orWhere(fn (Builder $q) => $q->where('role', UserRole::TawiAdmin->value)
                        ->whereHas('tawi', fn (Builder $t) => $t->where('tawis.jimbo_id', $jimbo)));
            }),

            UserRole::TawiAdmin => $query->where('role', UserRole::TawiAdmin->value)
                ->where('tawi_id', $tawi),

            default => $query->whereRaw('1 = 0'),
        };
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
                UserRole::DioceseAdmin => $applicant->diocese_id,
                UserRole::JimboAdmin => $applicant->jimbo?->diocese_id,
                UserRole::TawiAdmin => $tawi?->jimbo?->diocese_id,
                default => null,
            };

            if ($dioceseId !== null) {
                $w->orWhere(fn (Builder $q) => $q->where('role', UserRole::DioceseAdmin->value)
                    ->where('diocese_id', $dioceseId));
            }

            $jimboId = match ($applicant->role) {
                UserRole::JimboAdmin => $applicant->jimbo_id,
                UserRole::TawiAdmin => $tawi?->jimbo_id,
                default => null,
            };

            if ($jimboId !== null) {
                $w->orWhere(fn (Builder $q) => $q->where('role', UserRole::JimboAdmin->value)
                    ->where('jimbo_id', $jimboId));
            }

            // The leaders of the very Tawi being joined may vouch too.
            if ($applicant->role === UserRole::TawiAdmin && $applicant->tawi_id !== null) {
                $w->orWhere(fn (Builder $q) => $q->where('role', UserRole::TawiAdmin->value)
                    ->where('tawi_id', $applicant->tawi_id));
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
