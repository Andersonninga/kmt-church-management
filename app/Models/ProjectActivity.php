<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectActivity extends Model
{
    public const STATUSES = [
        'planned' => 'Imepangwa',
        'in_progress' => 'Inaendelea',
        'completed' => 'Imekamilika',
    ];

    protected $fillable = ['project_id', 'title', 'description', 'activity_date', 'status', 'recorded_by'];

    protected function casts(): array
    {
        return ['activity_date' => 'date'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(OrganizationalProject::class, 'project_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
