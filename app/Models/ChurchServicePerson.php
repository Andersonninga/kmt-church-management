<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChurchServicePerson extends Model
{
    public const CATEGORY_VISITOR = 'visitor';
    public const CATEGORY_BAPTIZED = 'baptized';
    public const CATEGORY_WELCOMED = 'welcomed';

    public const CATEGORIES = [
        self::CATEGORY_VISITOR => 'Mgeni (Visitor)',
        self::CATEGORY_BAPTIZED => 'Aliyebatizwa (Baptized)',
        self::CATEGORY_WELCOMED => 'Aliyekaribishwa (Welcomed)',
    ];

    protected $table = 'church_service_people';

    protected $fillable = [
        'church_service_id',
        'category',
        'member_id',
        'first_name',
        'middle_name',
        'last_name',
        'gender',
        'phone',
        'origin',
        'notes',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(ChurchService::class, 'church_service_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function fullName(): string
    {
        return trim(implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name])));
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }
}
