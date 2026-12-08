<?php

namespace App\Filament\Resources\CoursesAndCertifications;

use App\Filament\Filters\DateRangeFilter;
use App\Filament\Forms\Components\CloudinaryImageUpload;
use App\Filament\Forms\Components\CloudinaryRichEditor;
use App\Filament\Resources\CoursesAndCertifications\Pages\CreateLearningEntry;
use App\Filament\Resources\CoursesAndCertifications\Pages\EditLearningEntry;
use App\Filament\Resources\CoursesAndCertifications\Pages\ListLearningEntries;
use App\Models\LearningEntry;
use App\Support\CloudinaryImages;
use BackedEnum;
use Closure;
use DOMDocument;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class LearningEntryResource extends Resource
{
    protected static ?string $model = LearningEntry::class;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $slug = 'courses-and-certifications';

    protected static ?string $modelLabel = 'Course or Certification';

    protected static ?string $pluralModelLabel = 'Courses and Certifications';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    public static function form(Schema $schema): Schema
    {
        $imageDirectory = fn (Page $livewire, ?LearningEntry $record): string => ($record
            ?? new LearningEntry(['image_folder_key' => $livewire->imageFolderKey]))->imageDirectory();

        return $schema->components([
            Section::make('Basic Information')
                ->columns(2)
                ->schema([
                    TextInput::make('title')->label('Name')->required()->maxLength(255),
                    Select::make('type')
                        ->options(LearningEntry::TYPES)
                        ->default('course')
                        ->dehydrateStateUsing(fn (?string $state): string => $state ?: 'course'),
                    TextInput::make('provider')->maxLength(255),
                    CloudinaryRichEditor::make('short_description')
                        ->fileAttachmentsDirectory(fn (Page $livewire, ?LearningEntry $record): string => $imageDirectory($livewire, $record) . '/description')
                        ->columnSpanFull(),
                    CloudinaryRichEditor::make('description')
                        ->fileAttachmentsDirectory(fn (Page $livewire, ?LearningEntry $record): string => $imageDirectory($livewire, $record) . '/description')
                        ->columnSpanFull(),
                ]),
            Section::make('Media')
                ->schema([
                    CloudinaryImageUpload::make('image')
                        ->image()
                        ->directory(fn (Page $livewire, ?LearningEntry $record): string => $imageDirectory($livewire, $record) . '/image')
                        ->maxFiles(1)
                        ->dehydrateStateUsing(function (?string $state, CloudinaryImageUpload $component): ?string {
                            if (blank($state)) {
                                return null;
                            }

                            $publicId = app(CloudinaryImages::class)->publicId($state ?? '');

                            if (! str_starts_with($publicId ?? '', 'learning/images/')
                                && ! str_starts_with($publicId ?? '', $component->getDirectory() . '/')) {
                                throw ValidationException::withMessages([
                                    $component->getStatePath() => 'Upload an image to Cloudinary.',
                                ]);
                            }

                            return $state;
                        }),
                    TextInput::make('video_url')
                        ->label('Video URL or embed code')
                        ->helperText('Paste a video link or the iframe embed code from your video provider.')
                        ->maxLength(8192),
                        
                    TextInput::make('external_url')
                        ->label('Course or credential URL')
                        ->maxLength(2048),
                ]),
            Section::make('Display Settings')
                ->columns(2)
                ->schema([
                    TextInput::make('sort_order')
                        ->integer()
                        ->minValue(1)
                        ->maxValue(2147483647)
                        ->default(1)
                        ->dehydrateStateUsing(fn ($state): int => blank($state) ? 1 : (int) $state),
                    Toggle::make('is_featured')->label('Featured'),
                ]),
        ]);
    }

    private static function videoUrl(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        $url = trim($value);

        if (preg_match('/^<iframe\b/i', $url)) {
            $document = new DOMDocument;
            $document->loadHTML($url, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $url = trim($document->getElementsByTagName('iframe')->item(0)?->getAttribute('src') ?? '');
        }

        return strlen($url) <= 2048 && validator(['url' => $url], ['url' => 'required|url:http,https'])->passes()
            ? $url
            : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('image')->square(),
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('type')->formatStateUsing(fn (string $state): string => LearningEntry::TYPES[$state])->badge(),
                TextColumn::make('provider')->searchable(),
                IconColumn::make('is_featured')->label('Featured')->boolean()->sortable(),
                TextColumn::make('sort_order')->sortable(),
            ])
            ->filters([
                DateRangeFilter::make('created_at', 'Created date'),
                DateRangeFilter::make('updated_at', 'Updated date'),
                SelectFilter::make('type')->options(LearningEntry::TYPES),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLearningEntries::route('/'),
            'create' => CreateLearningEntry::route('/create'),
            'edit' => EditLearningEntry::route('/{record}/edit'),
        ];
    }
}
