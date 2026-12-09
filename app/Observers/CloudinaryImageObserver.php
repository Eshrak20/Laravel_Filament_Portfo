<?php

namespace App\Observers;

use App\Models\Blog;
use App\Models\LearningEntry;
use App\Models\Project;
use App\Models\Staff;
use App\Models\Testimonial;
use App\Support\CloudinaryImageCleanup;
use App\Support\CloudinaryImageReferences;
use Illuminate\Database\Eloquent\Model;
use WeakMap;

class CloudinaryImageObserver
{
    private static ?WeakMap $beforeDelete = null;

    public function __construct(
        private CloudinaryImageReferences $references,
        private CloudinaryImageCleanup $cleanup,
    ) {}

    public function updated(Model $record): void
    {
        $previous = $this->references->forRecord($record, $record->getRawOriginal());
        $current = $this->references->forRecord($record, $record->getAttributes());

        $this->cleanupAfterCommit($record, array_diff($previous, $current));
    }

    public function deleting(Model $record): void
    {
        // Read the related images before their rows can be removed by a foreign key.
        $related = match (true) {
            $record instanceof Project => $record->gallery(),
            $record instanceof Staff => $record->blogs(),
            default => null,
        };

        if (! $related || ! $record->getConnection()->getSchemaBuilder()->hasTable($related->getRelated()->getTable())) {
            return;
        }

        $images = [];
        $folders = [];

        foreach ($related->cursor() as $child) {
            array_push($images, ...$this->references->forRecord($child, $child->getAttributes()));

            if ($child instanceof Blog) {
                $folders[] = $child->imageDirectory();
            }
        }

        self::$beforeDelete ??= new WeakMap();
        self::$beforeDelete[$record] = ['images' => $images, 'folders' => $folders];
    }

    public function deleted(Model $record): void
    {
        $images = [
            ...$this->references->forRecord($record, $record->getRawOriginal()),
            ...(self::$beforeDelete[$record]['images'] ?? []),
        ];

        $folders = self::$beforeDelete[$record]['folders'] ?? [];

        if ($record instanceof Blog || $record instanceof Project || $record instanceof LearningEntry || $record instanceof Testimonial) {
            $folders[] = $record->imageDirectory();
        }

        if (isset(self::$beforeDelete[$record])) {
            unset(self::$beforeDelete[$record]);
        }

        $this->cleanupAfterCommit($record, $images, $folders);
    }

    private function cleanupAfterCommit(Model $record, array $images, array $folders = []): void
    {
        if (! $images && ! $folders) {
            return;
        }

        $connection = $record->getConnection();
        $connection->afterCommit(function () use ($connection, $images, $folders): void {
            foreach (array_unique($images) as $publicId) {
                $this->cleanup->deleteUnused($publicId, $connection->getName());
            }

            foreach (array_unique($folders) as $folder) {
                $this->cleanup->deleteEmptyFolder($folder);
            }
        });
    }
}
