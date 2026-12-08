<?php

namespace App\Filament\Forms\Components;

use App\Support\CloudinaryImages;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

trait UploadsCloudinaryImages
{
    protected function uploadImage(TemporaryUploadedFile $file, string $directory): string
    {
        try {
            $stream = $file->readStream();

            if (! is_resource($stream)) {
                throw new RuntimeException('The temporary image could not be read.');
            }

            try {
                return app(CloudinaryImages::class)->upload(
                    $stream,
                    $file->getClientOriginalName(),
                    $directory . '/' . hash('sha256', $file->getFilename()),
                );
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages([$this->getStatePath() => $exception->getMessage()]);
        }
    }
}
