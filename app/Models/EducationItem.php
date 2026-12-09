<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class EducationItem extends Model
{
    public const TYPES = ['education', 'course', 'certification'];

    protected $fillable = [
        'title', 'subtitle', 'status', 'icon', 'start_year', 'end_year',
        'description', 'institution', 'credential_url', 'type', 'logo',
        'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'start_year' => 'integer', 'end_year' => 'integer',
            'sort_order' => 'integer', 'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
