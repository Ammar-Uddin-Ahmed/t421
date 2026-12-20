<?php

namespace App\Filament\Resources\Lessons;

use App\Filament\Resources\Lessons\Pages\CreateLesson;
use App\Filament\Resources\Lessons\Pages\EditLesson;
use App\Filament\Resources\Lessons\Pages\ListLessons;
use App\Filament\Resources\Lessons\RelationManagers\PhrasesRelationManager;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\CourseModule;
use App\Models\Lesson;
use App\Services\LessonPlayer;
use App\Support\VideoEmbed;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use UnitEnum;

class LessonResource extends Resource
{
    protected static ?string $model = Lesson::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Catalog;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title_en';

    public static function getModelLabel(): string
    {
        return __('Lesson');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Lessons');
    }

    /** @return array<int, string> */
    public static function moduleOptions(): array
    {
        return CourseModule::query()
            ->with('course:id,title_en')
            ->orderBy('course_id')
            ->orderBy('sort')
            ->get()
            ->mapWithKeys(fn (CourseModule $module): array => [$module->id => ($module->course?->title_en ?? '—').' › '.$module->title_en])
            ->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('course_module_id')
                            ->label(__('Module'))
                            ->options(fn (): array => static::moduleOptions())
                            ->searchable()
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('title_en')
                            ->label(__('Title (English)'))
                            ->required(),
                        TextInput::make('title_ar')
                            ->label(__('Title (Arabic)'))
                            ->required()
                            ->extraInputAttributes(['dir' => 'rtl']),
                        Textarea::make('content_en')
                            ->label(__('Content (English)'))
                            ->rows(6),
                        Textarea::make('content_ar')
                            ->label(__('Content (Arabic)'))
                            ->rows(6)
                            ->extraInputAttributes(['dir' => 'rtl']),
                        LessonResource::videoUrlField(),
                        TextInput::make('duration_minutes')
                            ->label(__('Duration (minutes)'))
                            ->required()
                            ->numeric()
                            ->default(15),
                        TextInput::make('sort')
                            ->label(__('Sort'))
                            ->numeric()
                            ->default(0),
                        Toggle::make('is_preview')
                            ->label(__('Free preview')),
                        // F-113 learning objectives and prerequisite lessons (checked on the server when completing).
                        TagsInput::make('objectives_en')
                            ->label(__('Learning objectives (English)'))
                            ->placeholder(__('Add an objective')),
                        TagsInput::make('objectives_ar')
                            ->label(__('Learning objectives (Arabic)'))
                            ->placeholder(__('Add an objective')),
                        Select::make('prerequisites')
                            ->label(__('Complete these lessons first'))
                            ->relationship('prerequisites', 'title_en', fn ($query, ?Lesson $record) => $query->when($record, fn ($q) => $q->whereKeyNot($record->id)))
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->helperText(__('A learner cannot complete this lesson until they have completed these.'))
                            ->columnSpanFull(),
                    ]),
                static::playerSection(),
            ]);
    }

    /** F-105 lesson player: transcript, chapters and WebVTT captions (captions play with a self-hosted video file). */
    public static function playerSection(): Section
    {
        return Section::make(__('Video player'))
            ->columns(2)
            ->columnSpanFull()
            ->collapsible()
            ->schema([
                Textarea::make('transcript_en')
                    ->label(__('Transcript (English)'))
                    ->rows(6),
                Textarea::make('transcript_ar')
                    ->label(__('Transcript (Arabic)'))
                    ->rows(6)
                    ->extraInputAttributes(['dir' => 'rtl']),
                Repeater::make('chapters')
                    ->label(__('Chapters'))
                    ->schema([
                        TextInput::make('start_seconds')->label(__('Start (seconds)'))->integer()->minValue(0)->required(),
                        TextInput::make('title_en')->label(__('Chapter title (English)'))->required()->maxLength(120),
                        TextInput::make('title_ar')->label(__('Chapter title (Arabic)'))->maxLength(120)->extraInputAttributes(['dir' => 'rtl']),
                    ])
                    ->columns(3)
                    ->defaultItems(0)
                    ->addActionLabel(__('Add chapter'))
                    ->columnSpanFull(),
                static::captionsField('en', __('Captions (English)')),
                static::captionsField('ar', __('Captions (Arabic)')),
            ]);
    }

    /** A WebVTT caption file on the public disk. Only .vtt files that start with the WEBVTT signature are accepted. */
    public static function captionsField(string $lang, string $label): FileUpload
    {
        return FileUpload::make("captions_{$lang}_path")
            ->label($label)
            ->disk('public')
            ->directory('captions')
            ->visibility('public')
            ->acceptedFileTypes(['text/vtt', 'text/plain'])
            ->maxSize(1024)
            ->helperText(__('A WebVTT (.vtt) file. Captions show with a self-hosted video file.'))
            ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                if (! $value instanceof UploadedFile) {
                    return;
                }
                if (strtolower($value->getClientOriginalExtension()) !== 'vtt' || ! LessonPlayer::isWebVtt((string) file_get_contents($value->getRealPath(), length: 16))) {
                    $fail(__('Upload a WebVTT caption file (.vtt) that starts with WEBVTT.'));
                }
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('module.course'))
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('module.course.title_en')
                    ->label(__('Course'))
                    ->toggleable(),
                TextColumn::make('module.title_en')
                    ->label(__('Module')),
                TextColumn::make('title_en')
                    ->label(__('Title'))
                    ->description(fn (Lesson $record): string => $record->title_ar)
                    ->searchable(['title_en', 'title_ar']),
                TextColumn::make('duration_minutes')
                    ->label(__('Minutes'))
                    ->sortable(),
                IconColumn::make('is_preview')
                    ->label(__('Preview'))
                    ->boolean(),
                TextColumn::make('sort')
                    ->label(__('Sort'))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('course_module_id')
                    ->label(__('Module'))
                    ->options(fn (): array => static::moduleOptions())
                    ->searchable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            PhrasesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLessons::route('/'),
            'create' => CreateLesson::route('/create'),
            'edit' => EditLesson::route('/{record}/edit'),
        ];
    }

    /** The lesson video link: YouTube, Vimeo or a direct .mp4/.webm file. Normal page links are converted for playback. */
    public static function videoUrlField(): TextInput
    {
        return TextInput::make('video_url')
            ->label(__('Video URL'))
            ->maxLength(255)
            ->placeholder('https://www.youtube.com/watch?v=…')
            ->helperText(__('Paste a YouTube or Vimeo link, or a direct .mp4 file. Normal page links work.'))
            ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                if (filled($value) && ! VideoEmbed::isValid((string) $value)) {
                    $fail(__('Use a YouTube or Vimeo link, or a direct .mp4 or .webm file.'));
                }
            });
    }
}
