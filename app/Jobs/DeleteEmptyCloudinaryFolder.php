<?php

namespace App\Jobs;

use App\Support\CloudinaryImages;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DeleteEmptyCloudinaryFolder implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public array $backoff = [60, 300, 900];

    public function __construct(public string $folder) {}

    public function handle(CloudinaryImages $cloudinary): void
    {
        $cloudinary->deleteEmptyFolder($this->folder);
    }
}
