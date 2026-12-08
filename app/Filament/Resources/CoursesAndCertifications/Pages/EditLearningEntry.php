<?php

namespace App\Filament\Resources\CoursesAndCertifications\Pages;

use App\Filament\Resources\CoursesAndCertifications\LearningEntryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLearningEntry extends EditRecord
{
    protected static string $resource = LearningEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return LearningEntryResource::getUrl('index');
    }
}
