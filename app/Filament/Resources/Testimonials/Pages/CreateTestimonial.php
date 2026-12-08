<?php

namespace App\Filament\Resources\Testimonials\Pages;

use App\Filament\Resources\Testimonials\TestimonialResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

class CreateTestimonial extends CreateRecord
{
    protected static string $resource = TestimonialResource::class;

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
        return TestimonialResource::getUrl('index');
    }
}
