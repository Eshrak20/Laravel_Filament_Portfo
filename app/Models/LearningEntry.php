<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class LearningEntry extends Model
{
    public const TYPES = [
        'course' => 'Course',
        'certification' => 'Certification',
    ];

    protected $fillable = [
        'title',
        'slug',
        'type',
        'provider',
        'short_description',
        'description',
        'image',
        'image_folder_key',
        'video_url',
        'external_url',
        'sort_order',
        'is_featured',
    ];

    protected $hidden = ['image_folder_key'];

    protected $casts = [

        'sort_order' => 'integer',
        'is_featured' => 'boolean',
    ];

    public function imageDirectory(): string
    {
        return 'courses-and-certifications/entry-' . ($this->image_folder_key ?? $this->getKey());
    }

    protected static function booted(): void
    {
        static::creating(function (LearningEntry $entry): void {
            if (filled($entry->slug)) {
                return;
            }

            $base = trim(substr(Str::slug($entry->title), 0, 230), '-') ?: 'entry';
            $entry->slug = static::where('slug', $base)->exists()
                ? $base.'-'.Str::lower(Str::random(16))
                : $base;
        });
    }
}
