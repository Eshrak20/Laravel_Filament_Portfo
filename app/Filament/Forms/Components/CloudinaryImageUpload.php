<?php

namespace App\Filament\Forms\Components;

use App\Support\CloudinaryImages;
use Filament\Forms\Components\FileUpload;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class CloudinaryImageUpload extends FileUpload
{
    use UploadsCloudinaryImages;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fetchFileInformation(false);
        $this->getUploadedFileUsing(fn (string $file): array => [
            'name' => basename($file),
            'size' => 0,
            'type' => null,
            'url' => CloudinaryImages::url($file),
        ]);
        $this->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => $this->uploadImage(
            $file,
            $this->getDirectory() ?? 'uploads',
        ));
    }
}
