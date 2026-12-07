<?php

namespace App\Enums;

enum TransferStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Inasubiri Idhini',
            self::Approved => 'Imeidhinishwa',
            self::Rejected => 'Imekataliwa',
            self::Cancelled => 'Imesitishwa',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800',
            self::Approved => 'bg-emerald-100 text-emerald-800',
            self::Rejected => 'bg-red-100 text-red-800',
            self::Cancelled => 'bg-slate-200 text-slate-700',
        };
    }
}
