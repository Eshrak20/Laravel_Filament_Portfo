<?php

namespace App\Console\Commands;

use App\Models\Blog;
use App\Models\LearningEntry;
use App\Models\Project;
use App\Models\Testimonial;
use App\Support\CloudinaryImages;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class MigrateImagesToCloudinary extends Command
{
    protected $signature = 'images:migrate-to-cloudinary {--dry-run : List image fields that would be migrated}';

    protected $description = 'Upload existing public-disk image fields to Cloudinary and update their URLs';

    public function handle(CloudinaryImages $cloudinary): int
    {
        $fields = [
            'projects' => [
                'banner' => 'banner',
                'thumbnail' => 'thumbnail',
                'image' => 'image',
                'gallery_images' => 'gallery',
            ],
            'blogs' => ['featured_image' => 'blogs'],
            'learning_entries' => ['image' => 'image'],
            'gallery_images' => ['image' => 'gallery-images'],
            'project_galleries' => ['image' => 'gallery'],
            'abouts' => ['banner' => 'about'],
            'home_sections' => ['image' => 'home-sections'],
            'home_banners' => ['image' => 'home-banners'],
            'home_buildings' => ['image' => 'home-buildings'],
            'services' => ['image' => 'services'],
            'staff' => ['image' => 'staff'],
            'testimonials' => ['image' => 'profile', 'company_image' => 'company', 'images' => 'review-images'],
            'settings' => ['logo' => 'settings', 'logo_dark' => 'settings', 'favicon' => 'settings'],
        ];

        $updated = 0;
        $failed = 0;
        $dryRun = $this->option('dry-run');

        foreach ($fields as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $tableColumns = Schema::getColumnListing($table);
            $columns = array_intersect_key($columns, array_flip($tableColumns));
            $query = DB::table($table)->select('id', ...array_keys($columns));

            $labelColumns = array_intersect(['project_name', 'title', 'title_bng', 'name', 'site_name', 'section_key'], $tableColumns);
            $query->addSelect(...array_intersect(['image_folder_key', ...$labelColumns], $tableColumns));

            if ($table === 'project_galleries') {
                $query->addSelect('project_id');
            }

            foreach ($query->lazyById() as $record) {
                foreach ($columns as $column => $directory) {
                    $original = $record->{$column};

                    if ($original === null || $original === '') {
                        continue;
                    }

                    try {
                        $paths = in_array($column, ['gallery_images', 'images'], true)
                            ? json_decode($original, true, 512, JSON_THROW_ON_ERROR)
                            : $original;
                        $directory = match ($table) {
                            'blogs' => (new Blog)->newFromBuilder((array) $record)->imageDirectory(),
                            'projects' => (new Project)->newFromBuilder((array) $record)->imageDirectory() . '/' . $directory,
                            'learning_entries' => (new LearningEntry)->newFromBuilder((array) $record)->imageDirectory() . '/' . $directory,
                            'testimonials' => (new Testimonial)->newFromBuilder((array) $record)->imageDirectory() . '/' . $directory,
                            'project_galleries' => Project::findOrFail($record->project_id)->imageDirectory() . '/' . $directory,
                            default => $directory,
                        };

                        $description = '';
                        foreach ($labelColumns as $labelColumn) {
                            if (filled($record->{$labelColumn})) {
                                $description = $record->{$labelColumn};
                                break;
                            }
                        }

                        $convert = fn (?string $path) => $this->migratePath($cloudinary, $path, $directory, $description, $column, $dryRun);
                        $result = is_array($paths) ? array_map($convert, $paths) : $convert($paths);

                        if ($result === $paths) {
                            continue;
                        }

                        if ($dryRun) {
                            $this->line("Would migrate {$table} #{$record->id} {$column}");
                            $updated++;

                            continue;
                        }

                        $updated += DB::transaction(function () use ($table, $record, $column, $original, $result) {
                            $row = DB::table($table)->where('id', $record->id);

                            if ((clone $row)->lockForUpdate()->value($column) !== $original) {
                                return 0;
                            }

                            $value = is_array($result) ? json_encode($result, JSON_THROW_ON_ERROR) : $result;

                            return $row->update([$column => $value]);
                        });
                    } catch (Throwable $exception) {
                        $this->warn("Could not migrate {$table} #{$record->id} {$column}: {$exception->getMessage()}");
                        $failed++;
                    }
                }
            }
        }

        $verb = $dryRun ? 'eligible' : 'updated';
        $this->info("Image fields {$verb}: {$updated}. Failed: {$failed}.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function migratePath(CloudinaryImages $cloudinary, ?string $path, string $directory, string $description, string $purpose, bool $dryRun): ?string
    {
        if (! $path || CloudinaryImages::isRemote($path)) {
            return $path;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            throw new RuntimeException('The source image is missing from the public disk.');
        }

        if ($dryRun) {
            return 'cloudinary:' . $path;
        }

        $stream = $disk->readStream($path);

        if (! is_resource($stream)) {
            throw new RuntimeException('The source image could not be read.');
        }

        try {
            $publicId = $cloudinary->imagePublicId(
                $directory,
                $description ?: pathinfo($path, PATHINFO_FILENAME),
                $purpose,
                $path,
            );

            return $cloudinary->upload($stream, $path, $publicId);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }
}
