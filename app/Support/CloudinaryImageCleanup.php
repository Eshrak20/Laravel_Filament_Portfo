<?php

namespace App\Support;

use App\Jobs\DeleteEmptyCloudinaryFolder;
use App\Jobs\DeleteUnusedCloudinaryImage;
use Throwable;

class CloudinaryImageCleanup
{
    public function deleteUnused(string $publicId, string $connection): void
    {
        $this->run(new DeleteUnusedCloudinaryImage($publicId, $connection));
    }

    public function deleteEmptyFolder(string $folder): void
    {
        $this->run(new DeleteEmptyCloudinaryFolder($folder));
    }

    private function run(DeleteUnusedCloudinaryImage|DeleteEmptyCloudinaryFolder $job): void
    {
        try {
            app()->call([$job, 'handle']);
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
