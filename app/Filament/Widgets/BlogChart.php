<?php

namespace App\Filament\Widgets;

use App\Models\Blog;
use Filament\Widgets\ChartWidget;

class BlogChart extends ChartWidget
{
    protected ?string $heading = 'Blog Activity (Last 30 Days)';

    protected function getData(): array
    {
        $created = [];
        $updated = [];
        $labels = [];

        for ($i = 29; $i >= 0; $i--) {
            $date = now()->subDays($i);

            $labels[] = $date->format('d M');

            $created[] = Blog::whereDate('created_at', $date)->count();

            $updated[] = Blog::whereDate('updated_at', $date)->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Created',
                    'data' => $created,
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245,158,11,0.15)',
                    'fill' => true,
                    'tension' => 0.4,
                ],
                [
                    'label' => 'Updated',
                    'data' => $updated,
                    'borderColor' => '#8b5cf6',
                    'backgroundColor' => 'rgba(139,92,246,0.15)',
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