<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChurchServicePhoto extends Model
{
    protected $fillable = [
        'church_service_id',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'caption',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(ChurchService::class, 'church_service_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function humanSize(): string
    {
        $kb = max(1, (int) round($this->file_size / 1024));

        return "{$kb} KB";
    }
}
