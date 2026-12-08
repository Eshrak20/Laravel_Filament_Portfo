<?php

namespace App\Filament\Resources\CoursesAndCertifications\Pages;

use App\Filament\Resources\CoursesAndCertifications\LearningEntryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLearningEntries extends ListRecords
{
    protected static string $resource = LearningEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
