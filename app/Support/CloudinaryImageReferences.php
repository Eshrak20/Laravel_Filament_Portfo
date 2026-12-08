<?php

namespace App\Support;

use App\Models\About;
use App\Models\Blog;
use App\Models\GalleryImage;
use App\Models\HomeBuilding;
use App\Models\HomeSection;
use App\Models\LearningEntry;
use App\Models\Project;
use App\Models\ProjectGallery;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Staff;
use App\Models\Testimonial;
use DOMDocument;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;

class CloudinaryImageReferences
{
    private const FIELDS = [
        Project::class => ['banner', 'thumbnail', 'image', 'gallery_images', 'description'],
        LearningEntry::class => ['image', 'short_description', 'description'],
        Blog::class => ['featured_image', 'content', 'content_bng', 'summary', 'summary_bng'],
        GalleryImage::class => ['image'],
        ProjectGallery::class => ['image'],
        About::class => ['banner', 'who_we_are', 'mission', 'vission'],
        HomeSection::class => ['image'],
        HomeBuilding::class => ['image'],
        Service::class => ['image'],
        Setting::class => ['logo', 'logo_dark', 'favicon', 'seo_title', 'seo_description'],
        Staff::class => ['image', 'bio'],
        Testimonial::class => ['image', 'company_image', 'images'],
    ];

    public function __construct(private CloudinaryImages $cloudinary) {}

    public static function models(): array
    {
        return array_keys(self::FIELDS);
    }

    public function forRecord(Model $record, array $attributes): array
    {
        $values = array_intersect_key($attributes, array_flip(self::FIELDS[$record::class]));

        return array_unique(array_merge([], ...array_map($this->fromValue(...), array_values($values))));
    }

    public function isReferenced(Connection $connection, string $publicId): bool
    {
        $schema = $connection->getSchemaBuilder();

        foreach (self::FIELDS as $model => $fields) {
            $table = (new $model)->getTable();
            $fields = array_intersect($fields, $schema->getColumnListing($table));

            if (! $fields) {
                continue;
            }

            $query = $connection->table($table)->select(...$fields);

            foreach ($fields as $field) {
                $query->orWhere($field, 'like', '%' . basename($publicId) . '%');
            }

            foreach ($query->cursor() as $row) {
                foreach ((array) $row as $value) {
                    if (in_array($publicId, $this->fromValue($value), true)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    private function fromValue(?string $value): array
    {
        if (! $value || ! str_contains($value, 'res.cloudinary.com')) {
            return [];
        }

        if (str_starts_with($value, '[')) {
            $urls = array_filter(json_decode($value, true) ?? [], 'is_string');
        } elseif (str_contains($value, '<img')) {
            $document = new DOMDocument();
            $document->loadHTML($value, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $urls = [];

            foreach ($document->getElementsByTagName('img') as $image) {
                $urls[] = $image->getAttribute('src');
            }
        } else {
            $urls = [$value];
        }

        return array_filter(array_map($this->cloudinary->publicId(...), $urls));
    }
}
