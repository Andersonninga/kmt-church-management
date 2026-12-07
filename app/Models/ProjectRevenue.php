<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectRevenue extends Model
{
    protected $fillable = ['project_id', 'amount', 'received_date', 'source', 'reference', 'notes', 'recorded_by'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'received_date' => 'date',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(OrganizationalProject::class, 'project_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
