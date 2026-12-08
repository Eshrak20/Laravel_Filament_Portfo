<?php

namespace App\Filament\Resources\CoursesAndCertifications\Pages;

use App\Filament\Resources\CoursesAndCertifications\LearningEntryResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

class CreateLearningEntry extends CreateRecord
{
    protected static string $resource = LearningEntryResource::class;

    #[Locked]
    public string $imageFolderKey;

    protected function beforeFill(): void
    {
        $this->imageFolderKey = (string) Str::ulid();
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['image_folder_key'] = $this->imageFolderKey;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return LearningEntryResource::getUrl('index');
    }
}
