<?php

namespace App\Models;

use App\Support\CloudinaryImages;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'site_name',
        'site_tagline',
        'logo',
        'logo_dark',
        'favicon',
        'primary_phone',
        'secondary_phone',
        'primary_email',
        'address',
        'footer_text',
        'google_map_embed',
        'seo_title',
        'seo_description',
    ];



    public function getLogoAttribute($value)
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

    public function getLogoDarkAttribute($value)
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

    public function getFaviconAttribute($value)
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
