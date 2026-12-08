<?php

namespace App\Filament\Resources\Testimonials\Schemas;

use App\Filament\Forms\Components\CloudinaryImageUpload;
use App\Models\Testimonial;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TestimonialForm
{
    public static function configure(Schema $schema): Schema
    {
        $imageDirectory = fn (Page $livewire, ?Testimonial $record): string => ($record
            ?? new Testimonial(['image_folder_key' => $livewire->imageFolderKey]))->imageDirectory();

        return $schema->components([

            Section::make('Testimonial Details')
                ->schema([

                    Grid::make(2)->schema([

                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),

                        Select::make('star')
                            ->label('Rating')
                            ->options([
                                1 => '1 Star',
                                2 => '2 Stars',
                                3 => '3 Stars',
                                4 => '4 Stars',
                                5 => '5 Stars',
                            ])
                            ->default(5)
                            ->required(),

                        TextInput::make('company_name')
                            ->label('Company Name')
                            ->maxLength(255),

                        TextInput::make('company_title')
                            ->label('Company Title / Designation')
                            ->maxLength(255),

                        Toggle::make('is_published')
                            ->label('Published')
                            ->default(true),

                        CloudinaryImageUpload::make('company_image')
                            ->label('Company Picture')
                            ->image()
                            ->directory(fn (Page $livewire, ?Testimonial $record): string => $imageDirectory($livewire, $record) . '/company'),
                    ]),


                    TextInput::make('short_description')
                        ->maxLength(255),

                    Textarea::make('description')
                        ->rows(4)
                        ->columnSpanFull(),

                    CloudinaryImageUpload::make('images')
                        ->label('Feedback photos')
                        ->image()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                        ->multiple()
                        ->reorderable()
                        ->maxFiles(Testimonial::MAX_IMAGES)
                        ->maxSize(Testimonial::MAX_IMAGE_KILOBYTES)
                        ->directory(fn (Page $livewire, ?Testimonial $record): string => $imageDirectory($livewire, $record) . '/review-images')
                        ->columnSpanFull(),

                    CloudinaryImageUpload::make('image')
                        ->image()
                        ->directory(fn (Page $livewire, ?Testimonial $record): string => $imageDirectory($livewire, $record) . '/profile')
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
