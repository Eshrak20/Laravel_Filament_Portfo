<?php

namespace App\Filament\Resources\Blogs\Pages;

use App\Filament\Resources\Blogs\BlogResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

class CreateBlog extends CreateRecord
{
    protected static string $resource = BlogResource::class;
    #[Locked]
    public string $imageFolderKey;

    protected function beforeFill(): void
    {
        $this->imageFolderKey = (string) Str::ulid();
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['staff_id'] = Auth::user()->staff->id;

        $data['image_folder_key'] = $this->imageFolderKey;

        return $data;
    }
}
