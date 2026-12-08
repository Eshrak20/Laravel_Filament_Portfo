<?php

namespace App\Filament\Resources\Blogs\Schemas;

use App\Filament\Forms\Components\CloudinaryImageUpload;
use App\Filament\Forms\Components\CloudinaryRichEditor;
use App\Models\Blog;
use Filament\Resources\Pages\Page;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class BlogForm
{
    public static function configure(Schema $schema): Schema
    {
        // Editor attachments can upload before a new post has a database ID.
        $imageDirectory = fn (Page $livewire, ?Blog $record): string => $record?->imageDirectory()
            ?? 'blogs/' . $livewire->imageFolderKey;

        return $schema
            ->columns(3) // 🔥 Default 3-column layout
            ->components([

                // ================= BASIC INFO =================
                TextInput::make('title')
                    ->required()
                    ->maxLength(255)
                    ->reactive()
                    ->afterStateUpdated(
                        fn($state, callable $set) => $set('slug', Str::slug($state))
                    )
                    ->columnSpan(2),

                TextInput::make('slug')
                    ->required()
                    ->maxLength(255)
                    ->columnSpan(1),

                TextInput::make('title_bng')
                    ->label('Title (Bangla)')
                    ->maxLength(255)
                    ->columnSpan(2),
                TextInput::make('sort_order')
                    ->label('Order')
                    ->numeric()
                    ->minValue(1)
                    ->default(fn() => (Blog::max('sort_order') ?? 0) + 1),
                Select::make('category_id')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->columnSpan(1),

                // ================= STATUS =================
                Select::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'published' => 'Published',
                    ])
                    ->default('draft')
                    ->required()
                    ->columnSpan(1),
                CloudinaryImageUpload::make('featured_image')
                    ->image()
                    ->directory($imageDirectory)
                    ->imagePreviewHeight('200')
                    ->nullable(),
                DateTimePicker::make('published_at')
                    ->label('Publish Date')
                    ->default(now())
                    ->nullable()
                    ->columnSpan(2),


                Toggle::make('is_featured')
                    ->label('Featured Blog')
                    ->default(false)
                    ->inline(false)
                    ->columnSpan(1),
                // ================= SUMMARY (SIDE BY SIDE) =================
                Grid::make(2)
                    ->columnSpanFull()
                    ->schema([
                        CloudinaryRichEditor::make('summary')
                            ->fileAttachmentsDirectory($imageDirectory)
                            ->label('Summary (English)')
                            ->nullable(),

                        CloudinaryRichEditor::make('summary_bng')
                            ->fileAttachmentsDirectory($imageDirectory)
                            ->label('Summary (Bangla)')
                            ->nullable(),
                    ]),

                // ================= CONTENT (SIDE BY SIDE, BIG) =================
                Grid::make(2)
                    ->columnSpanFull()
                    ->schema([
                        CloudinaryRichEditor::make('content')
                            ->fileAttachmentsDirectory($imageDirectory)
                            ->label('Content (English)')
                            ->columnSpan(1)
                            ->nullable(),

                        CloudinaryRichEditor::make('content_bng')
                            ->fileAttachmentsDirectory($imageDirectory)
                            ->label('Content (Bangla)')
                            ->columnSpan(1)
                            ->nullable(),
                    ]),


            ]);
    }
}
