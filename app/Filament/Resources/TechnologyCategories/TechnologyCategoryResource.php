<?php

namespace App\Filament\Resources\TechnologyCategories;

use App\Filament\Resources\TechnologyCategories\Pages\CreateTechnologyCategory;
use App\Filament\Resources\TechnologyCategories\Pages\EditTechnologyCategory;
use App\Filament\Resources\TechnologyCategories\Pages\ListTechnologyCategories;
use App\Models\TechnologyCategory;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class TechnologyCategoryResource extends Resource
{
    protected static ?string $model = TechnologyCategory::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static string|UnitEnum|null $navigationGroup = 'Portfolio Content';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Technology Categories';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Category details')->icon('heroicon-o-tag')->schema([
                Grid::make(2)->schema([
                    TextInput::make('name')->required()->maxLength(255)->live(onBlur: true)->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),
                    TextInput::make('slug')->required()->alphaDash()->unique(ignoreRecord: true)->helperText('Used by the category API filter.'),
                    TextInput::make('sort_order')->numeric()->minValue(1)->default(1)->required(),
                    Toggle::make('is_active')->label('Visible publicly')->default(true),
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
                TextColumn::make('name')->searchable()->sortable()->weight('bold'),
                TextColumn::make('slug')->copyable()->color('gray'),
                TextColumn::make('technologies_count')->counts('technologies')->label('Technologies')->sortable(),
                IconColumn::make('is_active')->label('Visible')->boolean()->sortable(),
            ])
            ->filters([TernaryFilter::make('is_active')->label('Visibility')])
            ->recordActions([
                \Filament\Actions\EditAction::make(),
                \Filament\Actions\DeleteAction::make(),
            ])
            ->toolbarActions([
                \Filament\Actions\BulkActionGroup::make([\Filament\Actions\DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListTechnologyCategories::route('/'), 'create' => CreateTechnologyCategory::route('/create'), 'edit' => EditTechnologyCategory::route('/{record}/edit')];
    }
}
