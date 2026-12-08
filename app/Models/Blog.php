<?php

namespace App\Models;

use App\Support\CloudinaryImages;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @method static max(string $string)
 */
class Blog extends Model
{
    protected $fillable = [
        'title',
        'title_bng',
        'slug',
        'content',
        'summary',
        'content_bng',
        'summary_bng',
        'featured_image',
        'image_folder_key',
        'staff_id',
        'category_id',
        'sort_order',
        'status',
        'is_featured',
        'published_at',
    ];
    protected $hidden = ['image_folder_key'];

    protected $casts = [
        'published_at' => 'datetime',
        'is_featured' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Blog $blog) {
            if (!$blog->sort_order) {
                $blog->sort_order = (static::max('sort_order') ?? 0) + 1;
            }
        });
    }

    public function imageDirectory(): string
    {
        return 'blogs/' . ($this->image_folder_key ?? 'blog-' . $this->getKey());
    }

    public function getFeaturedImageAttribute($value)
    {
        if (!$value) {
            return null;
        }

        // Check if the request is from API (prefix or expects JSON)
        if (request()->is('api/*') || request()->expectsJson()) {
            return CloudinaryImages::url($value);
        }

        // For Filament or web usage
        return $value;
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
