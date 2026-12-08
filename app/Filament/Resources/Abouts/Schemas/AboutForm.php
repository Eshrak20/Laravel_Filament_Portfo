<?php

namespace App\Filament\Resources\Abouts\Schemas;

use App\Filament\Forms\Components\CloudinaryImageUpload;
use App\Filament\Forms\Components\CloudinaryRichEditor;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AboutForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('About Content')
                    ->schema([
                        Grid::make(2)->schema([

                            CloudinaryRichEditor::make('who_we_are')
                                ->fileAttachmentsDirectory('abouts/editor')
                                ->label('Who We Are')
                                ->columnSpanFull(),

                            CloudinaryRichEditor::make('mission')
                                ->fileAttachmentsDirectory('abouts/editor')
                                ->label('Our Mission')
                                ->columnSpanFull(),

                            CloudinaryRichEditor::make('vission')
                                ->fileAttachmentsDirectory('abouts/editor')
                                ->label('Our Vision')
                                ->columnSpanFull(),
                        ]),
                    ]),

                Section::make('Banner')
                    ->schema([
                        CloudinaryImageUpload::make('banner')
                            ->label('Banner Image')
                            ->image()
                            ->required()
                            ->directory('about')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
