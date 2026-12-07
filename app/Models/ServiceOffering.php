<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceOffering extends Model
{
    public const COMMON_TYPES = [
        'Sadaka ya Kawaida',
        'Zaka',
        'Shukrani',
        'Sadaka ya Ujenzi',
        'Sadaka ya Vijana',
        'Sadaka ya Kina Mama',
        'Sadaka ya Watoto',
        'Sadaka ya Umisheni',
        'Sadaka ya Maskini / Msaada',
    ];

    protected $fillable = ['church_service_id', 'offering_type', 'amount', 'notes'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(ChurchService::class, 'church_service_id');
    }
}
