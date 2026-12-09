<?php

namespace App\Filament\Resources\EducationItems;

use App\Filament\Forms\Components\CloudinaryImageUpload;
use App\Filament\Resources\EducationItems\Pages\CreateEducationItem;
use App\Filament\Resources\EducationItems\Pages\EditEducationItem;
use App\Filament\Resources\EducationItems\Pages\ListEducationItems;
use App\Models\EducationItem;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class EducationItemResource extends Resource
{
    protected static ?string $model = EducationItem::class;

    protected static ?string $recordTitleAttribute = 'title';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static string|UnitEnum|null $navigationGroup = 'Portfolio Content';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Education & Learning';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Learning item')
                ->description('Add a school, course, or certification to your learning journey.')
                ->icon('heroicon-o-book-open')
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('title')->label('Provider / School')->required()->maxLength(255),
                        TextInput::make('subtitle')->label('Program / Degree')->required()->maxLength(255),
                        TextInput::make('status')->placeholder('Completed, Running, Certified')->required()->maxLength(255),
                        Select::make('type')->options(array_combine(EducationItem::TYPES, ['Education', 'Course', 'Certification']))->required()->native(false),
                        TextInput::make('institution')->label('Institution (optional)')->maxLength(255),
                        TextInput::make('icon')->label('Frontend icon name')->placeholder('FaUniversity')->helperText('Keep the existing frontend icon name.')->required()->maxLength(100),
                    ]),
                    Textarea::make('description')->rows(4)->columnSpanFull(),
                ]),
            Section::make('Timeline & links')
                ->icon('heroicon-o-calendar-days')
                ->schema([
                    Grid::make(4)->schema([
                        TextInput::make('start_year')->numeric()->minValue(1900)->maxValue((int) date('Y') + 10)->required(),
                        TextInput::make('end_year')->numeric()->minValue(1900)->maxValue((int) date('Y') + 10)->helperText('Leave empty if ongoing.'),
                        TextInput::make('sort_order')->numeric()->minValue(1)->default(1)->required(),
                        Toggle::make('is_active')->label('Visible publicly')->default(true),
                    ]),
                    Grid::make(2)->schema([
                        TextInput::make('credential_url')->url()->maxLength(2048),
                        CloudinaryImageUpload::make('logo')
                            ->label('Institution logo')
                            ->image()
                            ->directory('education/logos')
                            ->imagePreviewHeight('120')
                            ->openable()
                            ->downloadable()
                            ->maxFiles(1),
                    ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('sort_order')->label('#')->sortable(),
                TextColumn::make('title')->label('Provider')->searchable()->sortable()->weight('bold'),
                TextColumn::make('subtitle')->label('Program')->searchable()->limit(35),
                TextColumn::make('type')->badge()->color(fn (string $state): string => match ($state) {
                    'education' => 'primary', 'course' => 'info', default => 'success'
                }),
                TextColumn::make('start_year')->formatStateUsing(fn ($record): string => $record->start_year.' - '.($record->end_year ?? 'Present'))->label('Timeline'),
                TextColumn::make('status')->badge()->color('gray'),
                IconColumn::make('is_active')->label('Visible')->boolean()->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')->options(array_combine(EducationItem::TYPES, ['Education', 'Course', 'Certification'])),
                TernaryFilter::make('is_active')->label('Visibility'),
            ])
            ->recordActions([
                \Filament\Actions\EditAction::make(),
                \Filament\Actions\DeleteAction::make(),
            ])
            ->toolbarActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListEducationItems::route('/'), 'create' => CreateEducationItem::route('/create'), 'edit' => EditEducationItem::route('/{record}/edit')];
    }
}
