<?php

namespace App\Jobs;

use App\Support\CloudinaryImageReferences;
use App\Support\CloudinaryImages;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class DeleteUnusedCloudinaryImage implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public array $backoff = [60, 300, 900];

    public function __construct(public string $publicId, public string $databaseConnection) {}

    public function handle(CloudinaryImageReferences $references, CloudinaryImages $cloudinary): void
    {
        if (! $references->isReferenced(DB::connection($this->databaseConnection), $this->publicId)) {
            $cloudinary->destroy($this->publicId);
        }
    }
}
