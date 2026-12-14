<?php

namespace App\Enums;

/**
 * Whether a self-registered account has been cleared by an administrator.
 *
 * Accounts an administrator creates directly are Approved from the start;
 * only self-service ("Continue with Google") registrations start Pending.
 */
enum ApprovalStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Inasubiri idhini',
            self::Approved => 'Imeidhinishwa',
            self::Rejected => 'Imekataliwa',
        };
    }

    /** Tailwind classes for the status pill. */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800',
            self::Approved => 'bg-emerald-100 text-emerald-800',
            self::Rejected => 'bg-rose-100 text-rose-800',
        };
    }
}
