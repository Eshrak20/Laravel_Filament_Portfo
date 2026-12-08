<?php

namespace App\Observers;

use App\Models\Project;
use App\Models\Staff;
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

        foreach ($related->cursor() as $child) {
            array_push($images, ...$this->references->forRecord($child, $child->getAttributes()));
        }

        self::$beforeDelete ??= new WeakMap();
        self::$beforeDelete[$record] = $images;
    }

    public function deleted(Model $record): void
    {
        $images = [
            ...$this->references->forRecord($record, $record->getRawOriginal()),
            ...(self::$beforeDelete[$record] ?? []),
        ];

        if (isset(self::$beforeDelete[$record])) {
            unset(self::$beforeDelete[$record]);
        }

        $this->cleanupAfterCommit($record, $images);
    }

    private function cleanupAfterCommit(Model $record, array $images): void
    {
        if (! $images) {
            return;
        }

        $connection = $record->getConnection();
        $connection->afterCommit(function () use ($connection, $images): void {
            foreach (array_unique($images) as $publicId) {
                $this->cleanup->deleteUnused($publicId, $connection->getName());
            }
        });
    }
}
