<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Technology extends Model
{
    protected $fillable = [
        'technology_category_id', 'name', 'image', 'color_name', 'hex_code',
        'description', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return ['technology_category_id' => 'integer', 'sort_order' => 'integer', 'is_active' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TechnologyCategory::class, 'technology_category_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
