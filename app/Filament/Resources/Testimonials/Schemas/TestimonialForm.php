<?php

namespace App\Filament\Resources\Testimonials\Schemas;

use App\Filament\Forms\Components\CloudinaryImageUpload;
use App\Models\Testimonial;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TestimonialForm
{
    public static function configure(Schema $schema): Schema
    {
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
                            ->directory('testimonials/company'),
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
                        ->directory('testimonials/feedback')
                        ->columnSpanFull(),

                    CloudinaryImageUpload::make('image')
                        ->image()
                        ->directory('testimonials')
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
