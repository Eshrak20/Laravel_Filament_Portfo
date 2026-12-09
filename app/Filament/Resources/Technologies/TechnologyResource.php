<?php

namespace App\Filament\Resources\Technologies;

use App\Filament\Resources\Technologies\Pages\CreateTechnology;
use App\Filament\Resources\Technologies\Pages\EditTechnology;
use App\Filament\Resources\Technologies\Pages\ListTechnologies;
use App\Models\Technology;
use BackedEnum;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class TechnologyResource extends Resource
{
    protected static ?string $model = Technology::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cpu-chip';

    protected static string|UnitEnum|null $navigationGroup = 'Portfolio Content';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'My Technologies';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Technology details')
                ->description('Manage the technologies shown in your portfolio.')
                ->icon('heroicon-o-cpu-chip')
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('name')->required()->maxLength(255),
                        Select::make('technology_category_id')->label('Category')->relationship('category', 'name', fn ($query) => $query->orderBy('sort_order'))->searchable()->preload()->required()->native(false),
                        FileUpload::make('image')->label('Logo')->disk('public')->directory('technologies')->image()->imageEditor()->imagePreviewHeight('120')->openable()->downloadable()->required()->columnSpanFull(),
                        TextInput::make('color_name')->placeholder('Light Blue')->maxLength(100),
                        ColorPicker::make('hex_code')->label('Brand color')->required(),
                    ]),
                    Textarea::make('description')->rows(3)->columnSpanFull(),
                ]),
            Section::make('Display settings')->icon('heroicon-o-adjustments-horizontal')->schema([
                Grid::make(2)->schema([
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
                ImageColumn::make('image')->disk('public')->square()->size(44),
                TextColumn::make('name')->searchable()->sortable()->weight('bold'),
                TextColumn::make('category.name')->label('Category')->badge()->sortable(),
                ColorColumn::make('hex_code')->label('Color'),
                TextColumn::make('hex_code')->fontFamily('mono')->copyable(),
                IconColumn::make('is_active')->label('Visible')->boolean()->sortable(),
            ])
            ->filters([
                SelectFilter::make('technology_category_id')->label('Category')->relationship('category', 'name'),
                TernaryFilter::make('is_active')->label('Visibility'),
            ])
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
        return ['index' => ListTechnologies::route('/'), 'create' => CreateTechnology::route('/create'), 'edit' => EditTechnology::route('/{record}/edit')];
    }
}
