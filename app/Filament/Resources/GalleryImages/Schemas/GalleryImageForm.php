<?php

namespace App\Filament\Resources\GalleryImages\Schemas;

use App\Filament\Forms\Components\CloudinaryImageUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class GalleryImageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([

            Section::make('Image Details')
                ->schema([

                    Grid::make(2)->schema([

                TextInput::make('title')
                            // ->required()
                            ->maxLength(255),

                        TextInput::make('place')
                            ->maxLength(255),
                    ]),

                    Textarea::make('description')
                        ->rows(3)
                        ->columnSpanFull(),

                    CloudinaryImageUpload::make('image')
                        ->required()
                        ->image()
                        ->directory('gallery-images')
                        ->required()
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
