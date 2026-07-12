<?php

namespace App\Filament\Resources\HomeMetrics\Pages;

use App\Filament\Resources\HomeMetrics\HomeMetricResource;
use Filament\Resources\Pages\CreateRecord;

class CreateHomeMetric extends CreateRecord
{
    protected static string $resource = HomeMetricResource::class;
    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
