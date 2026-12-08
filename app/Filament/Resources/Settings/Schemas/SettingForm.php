<?php

namespace App\Filament\Resources\Settings\Schemas;

use App\Filament\Forms\Components\CloudinaryImageUpload;
use App\Filament\Forms\Components\CloudinaryRichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SettingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([

            Section::make('Site Information')
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('site_name')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('site_tagline')
                            ->maxLength(255),
                    ]),
                ]),

            Section::make('Branding')
                ->schema([
                    Grid::make(3)->schema([
                        CloudinaryImageUpload::make('logo')
                            ->image()
                            ->directory('settings'),

                        CloudinaryImageUpload::make('logo_dark')
                            ->image()
                            ->directory('settings'),

                        CloudinaryImageUpload::make('favicon')
                            ->image()
                            ->directory('settings'),
                    ]),
                ]),

            Section::make('Contact Information')
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('primary_phone'),
                        TextInput::make('secondary_phone'),
                        TextInput::make('primary_email')
                            ->email(),
                    ]),

                    Textarea::make('address')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),

            Section::make('Footer & Map')
                ->schema([
                    Textarea::make('footer_text')
                        ->columnSpanFull(),

                    Textarea::make('google_map_embed')
                        ->rows(4)
                        ->helperText('Paste Google Map iframe code here')
                        ->columnSpanFull(),
                ]),

            Section::make('SEO Settings')
                ->collapsed()
                ->schema([
                    CloudinaryRichEditor::make('seo_title')
                        ->fileAttachmentsDirectory('settings/editor')
                        ->label('SEO Title'),

                    CloudinaryRichEditor::make('seo_description')
                        ->fileAttachmentsDirectory('settings/editor')
                        ->label('SEO Description'),
                ]),
        ]);
    }
}
