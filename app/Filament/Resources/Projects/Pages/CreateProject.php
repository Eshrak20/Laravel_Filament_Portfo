<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

class CreateProject extends CreateRecord
{
    protected static string $resource = ProjectResource::class;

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
        return ProjectResource::getUrl('index');
    }
}
