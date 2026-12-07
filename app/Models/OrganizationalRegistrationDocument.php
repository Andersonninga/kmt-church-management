<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrganizationalRegistrationDocument extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'document_type', 'title', 'original_name', 'file_path', 'mime_type',
        'size', 'description', 'uploaded_by', 'deleted_by',
    ];

    protected function casts(): array
    {
        return ['size' => 'integer'];
    }

    public function documentable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function typeLabel(): string
    {
        return config('kmt.document_types.'.$this->document_type, $this->document_type);
    }

    public function humanSize(): string
    {
        $size = (float) $this->size;
        foreach (['B', 'KB', 'MB', 'GB'] as $unit) {
            if ($size < 1024) {
                return round($size, 1).' '.$unit;
            }
            $size /= 1024;
        }

        return round($size, 1).' TB';
    }
}
