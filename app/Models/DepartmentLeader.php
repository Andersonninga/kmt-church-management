<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepartmentLeader extends Model
{
    protected $fillable = [
        'department_id',
        'full_name',
        'title',
        'phone',
        'email',
        'term_start',
        'term_end',
        'is_active',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'term_start' => 'date',
            'term_end' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(OrganizationalDepartment::class, 'department_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
