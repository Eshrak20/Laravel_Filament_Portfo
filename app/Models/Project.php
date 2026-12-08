<?php

namespace App\Models;

use App\Support\CloudinaryImages;
use Illuminate\Database\Eloquent\Model;

/**
 * @method static max(string $string)
 */
class Project extends Model
{
    protected $fillable = [
        // Core
        'project_name',
        'slug',
        'project_type',
        'project_category',
        'sort_order',
        'is_featured',
        'is_published',
        'status',

        // Descriptions
        'short_description',
        'description',

        // Tech Stack
        'frontend_tech',
        'backend_tech',
        'database_tech',
        'tools',

        // Client Info
        'client_name',
        'client_company',
        'client_review',
        'client_rating',

        // Media
        'banner',
        'image_folder_key',
        'thumbnail',
        'gallery_images',
        'project_video',
        'live_url',
        'github_url',

        // Timeline
        'start_date',
        'handover_date',

        // SEO
        'seo_title',
        'seo_description',
    ];

    protected $attributes = [
        'is_published' => false,
    ];

    protected $hidden = ['image_folder_key'];

    protected $casts = [

        'sort_order'     => 'integer',
        'is_featured'    => 'boolean',
        'is_published'   => 'boolean',
        'gallery_images' => 'array',
        'start_date'     => 'date',
        'handover_date'  => 'date',
        'client_rating'  => 'integer',
    ];

    public function imageDirectory(): string
    {
        return 'projects/project-' . ($this->image_folder_key ?? $this->getKey());
    }

    protected static function booted(): void
    {
        static::creating(function (Project $project) {
            if (!$project->sort_order) {
                $project->sort_order = (static::max('sort_order') ?? 0) + 1;
            }
        });
    }

    public function getThumbnailAttribute($value)
    {
        return request()->is('api/*') || request()->expectsJson()
            ? CloudinaryImages::url($value)
            : $value;
    }

    public function getImageAttribute($value)
    {
        if (!$value) {
            return null;
        }

        if (request()->is('api/*') || request()->expectsJson()) {
            return CloudinaryImages::url($value);
        }

        return $value;
    }

    public function getBannerAttribute($value)
    {
        if (!$value) {
            return null;
        }

        if (request()->is('api/*') || request()->expectsJson()) {
            return CloudinaryImages::url($value);
        }

        return $value;
    }

    public function gallery()
    {
        return $this->hasMany(ProjectGallery::class);
    }
}
