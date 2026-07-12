<?php

namespace App\Filament\Widgets;

use App\Models\Blog;
use App\Models\Project;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BlogStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Total Blogs', Blog::count())
                ->description('All blog posts')
                ->descriptionIcon('heroicon-m-document-text')
                ->color('primary'),

            Stat::make('Featured Blogs', Blog::where('is_featured', true)->count())
                ->description('Featured blog posts')
                ->descriptionIcon('heroicon-m-star')
                ->color('success'),

            Stat::make('Total Projects', Project::count())
                ->description('All projects')
                ->descriptionIcon('heroicon-m-folder')
                ->color('warning'),

            Stat::make('Featured Projects', Project::where('is_featured', true)->count())
                ->description('Featured projects')
                ->descriptionIcon('heroicon-m-star')
                ->color('danger'),
        ];
    }
}