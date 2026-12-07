<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case NationalAdmin = 'national_admin';
    case DioceseAdmin = 'diocese_admin';
    case JimboAdmin = 'jimbo_admin';
    case TawiAdmin = 'tawi_admin';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Msimamizi Mkuu wa KMT (Super Admin)',
            self::NationalAdmin => 'Msimamizi wa Taifa (National Admin)',
            self::DioceseAdmin => 'Msimamizi wa Dayosisi (Diocese Admin)',
            self::JimboAdmin => 'Msimamizi wa Jimbo (Jimbo Admin)',
            self::TawiAdmin => 'Msimamizi wa Tawi (Tawi Admin)',
        };
    }

    public function isNational(): bool
    {
        return in_array($this, [self::SuperAdmin, self::NationalAdmin], true);
    }

    /** The users-table column holding the unit this role is assigned to. */
    public function unitColumn(): ?string
    {
        return match ($this) {
            self::DioceseAdmin => 'diocese_id',
            self::JimboAdmin => 'jimbo_id',
            self::TawiAdmin => 'tawi_id',
            default => null,
        };
    }

    public function requiresUnit(): bool
    {
        return $this->unitColumn() !== null;
    }
}
