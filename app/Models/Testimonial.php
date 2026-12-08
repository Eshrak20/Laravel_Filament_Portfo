<?php

namespace App\Models;

use App\Support\CloudinaryImages;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    public const MAX_IMAGES = 6;
    public const MAX_IMAGE_KILOBYTES = 1024;
    public const MAX_DESCRIPTION_LENGTH = 5000;

    protected $fillable = [
        'name',
        'company_name',
        'company_title',
        'company_image',
        'short_description',
        'description',
        'star',
        'image',
        'images',
        'image_folder_key',
        'is_published',
    ];

    protected $hidden = ['image_folder_key'];

    protected $casts = [
        'star' => 'integer',
        'images' => 'array',
        'is_published' => 'boolean',
    ];

    protected $attributes = [
        'images' => '[]',
        'is_published' => true,
    ];


    public function imageDirectory(): string
    {
        return 'testimonials/testimonial-' . ($this->image_folder_key ?? $this->getKey());
    }

    public function getImagesAttribute($value): array
    {
        return $this->castAttribute('images', $value) ?? [];
    }

    public function getCompanyImageAttribute($value)
    {
        return request()->is('api/*') || request()->expectsJson()
            ? CloudinaryImages::url($value)
            : $value;
    }

    public function getImageAttribute($value)
    {
        if (! $value) {
            return null;
        }

        // Check if the request is from API (prefix or expects JSON)
        if (request()->is('api/*') || request()->expectsJson()) {
            return CloudinaryImages::url($value);
        }

        // For Filament or web usage
        return $value;
    }
}
