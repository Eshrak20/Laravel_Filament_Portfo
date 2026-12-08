<?php

namespace App\Filament\Resources\Projects\Tables;

use App\Filament\Filters\DateRangeFilter;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([

                TextColumn::make('id')
                    ->sortable()
                    ->toggleable(),

                ImageColumn::make('thumbnail')
                    ->disk('public')
                    ->height(50)
                    ->square()
                    ->toggleable(),
                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('project_name')
                    ->searchable()
                    ->sortable()
                    ->limit(40),

                BadgeColumn::make('project_type')
                    ->colors([
                        'info' => 'web',
                        'success' => 'mobile',
                        'warning' => 'desktop',
                        'primary' => 'api',
                    ])
                    ->sortable(),

                BadgeColumn::make('project_category')
                    ->colors([
                        'info' => 'frontend',
                        'success' => 'backend',
                        'warning' => 'fullstack',
                    ])
                    ->sortable(),

                BadgeColumn::make('status')
                    ->colors([
                        'warning' => 'ongoing',
                        'success' => 'completed',
                        'danger' => 'paused',
                    ])
                    ->sortable(),

                IconColumn::make('is_published')
                    ->label('Published')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-pencil-square')
                    ->tooltip(fn (bool $state): string => $state ? 'Published' : 'Draft')
                    ->sortable(),

                TextColumn::make('client_name')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('start_date')
                    ->date()
                    ->toggleable(),

                TextColumn::make('handover_date')
                    ->date()
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->since()
                    ->label('Created'),
            ])
            ->filters([
                DateRangeFilter::make('start_date', 'Start date'),
                DateRangeFilter::make('handover_date', 'Handover date'),
                DateRangeFilter::make('created_at', 'Created date'),
                DateRangeFilter::make('updated_at', 'Updated date'),

                TernaryFilter::make('is_published')
                    ->label('Publication')
                    ->trueLabel('Published')
                    ->falseLabel('Draft'),

                SelectFilter::make('project_type')
                    ->options([
                        'web' => 'Web',
                        'mobile' => 'Mobile',
                        'desktop' => 'Desktop',
                        'api' => 'API',
                    ]),

                SelectFilter::make('project_category')
                    ->options([
                        'frontend' => 'Frontend',
                        'backend' => 'Backend',
                        'fullstack' => 'Full Stack',
                    ]),

                SelectFilter::make('status')
                    ->options([
                        'ongoing' => 'Ongoing',
                        'completed' => 'Completed',
                        'paused' => 'Paused',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
