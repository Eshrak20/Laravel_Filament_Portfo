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
                $cloudinary = app(CloudinaryImages::class);
                $filename = $file->getClientOriginalName();

                return $cloudinary->upload(
                    $stream,
                    $filename,
                    $cloudinary->imagePublicId(
                        $directory,
                        $this->imageDescription($filename),
                        $this->getName(),
                        $file->getFilename(),
                    ),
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

    private function imageDescription(string $filename): string
    {
        foreach (['project_name', 'title', 'title_bng', 'name', 'site_name', 'section_key'] as $field) {
            $value = data_get($this->getLivewire(), $this->resolveRelativeStatePath($field))
                ?? data_get($this->getRecord(), $field);

            if (is_string($value) && filled($value)) {
                return $value;
            }
        }

        return pathinfo($filename, PATHINFO_FILENAME);
    }
}
