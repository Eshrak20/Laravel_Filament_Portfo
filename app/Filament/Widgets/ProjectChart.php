<?php

namespace App\Filament\Widgets;

use App\Models\Project;
use Filament\Widgets\ChartWidget;

class ProjectChart extends ChartWidget
{
    protected ?string $heading = 'Project Activity (Last 30 Days)';

    protected function getData(): array
    {
        $created = [];
        $updated = [];
        $labels = [];

        for ($i = 29; $i >= 0; $i--) {
            $date = now()->subDays($i);

            $labels[] = $date->format('d M');

            $created[] = Project::whereDate('created_at', $date)->count();

            $updated[] = Project::whereDate('updated_at', $date)->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Created',
                    'data' => $created,
                    'borderColor' => '#3b82f6',
                    'backgroundColor' => 'rgba(59,130,246,0.15)',
                    'fill' => true,
                    'tension' => 0.4,
                ],
                [
                    'label' => 'Updated',
                    'data' => $updated,
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16,185,129,0.15)',
                    'fill' => true,
                    'tension' => 0.4,
                ],
            ],

            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}