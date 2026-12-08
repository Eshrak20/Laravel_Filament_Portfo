<?php

namespace App\Filament\Resources\CoursesAndCertifications\Pages;

use App\Filament\Resources\CoursesAndCertifications\LearningEntryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateLearningEntry extends CreateRecord
{
    protected static string $resource = LearningEntryResource::class;

    protected function getRedirectUrl(): string
    {
        return LearningEntryResource::getUrl('index');
    }
}
