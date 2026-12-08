<?php

namespace App\Support;

use App\Jobs\DeleteUnusedCloudinaryImage;
use Throwable;

class CloudinaryImageCleanup
{
    public function __construct(
        private CloudinaryImageReferences $references,
        private CloudinaryImages $cloudinary,
    ) {}

    public function deleteUnused(string $publicId, string $connection): void
    {
        $job = new DeleteUnusedCloudinaryImage($publicId, $connection);

        try {
            $job->handle($this->references, $this->cloudinary);
        } catch (Throwable $exception) {
            report($exception);

            try {
                dispatch($job)->delay(now()->addMinute());
            } catch (Throwable $retryException) {
                report($retryException);
            }
        }
    }
}
