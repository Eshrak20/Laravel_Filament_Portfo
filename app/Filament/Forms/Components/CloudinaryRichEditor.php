<?php

namespace App\Filament\Forms\Components;

use App\Support\CloudinaryImages;
use Filament\Forms\Components\RichEditor;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class CloudinaryRichEditor extends RichEditor
{
    use UploadsCloudinaryImages;

    public function getFileAttachmentUrl(mixed $file): ?string
    {
        if (is_string($file) && CloudinaryImages::isRemote($file)) {
            return $file;
        }

        return parent::getFileAttachmentUrl($file);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->fileAttachmentsVisibility('public');
        $this->saveUploadedFileAttachmentUsing(fn (TemporaryUploadedFile $file): string => $this->uploadImage(
            $file,
            $this->getFileAttachmentsDirectory() ?? 'editor',
        ));
    }
}
