<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditProject extends EditRecord
{
    protected static string $resource = ProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return ProjectResource::getUrl('index');
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['gallery_images'] = array_values(array_unique([
            ...($data['gallery_images'] ?? []),
            ...$this->record->gallery()->pluck('image')->all(),
        ]));

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return $record->getConnection()->transaction(function () use ($record, $data): Model {
            parent::handleRecordUpdate($record, $data);

            // Saving this form moves legacy gallery rows into gallery_images.
            $record->gallery()->eachById(fn (Model $image) => $image->delete());

            return $record;
        });
    }
}
