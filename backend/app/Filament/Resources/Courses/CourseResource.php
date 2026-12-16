<?php

namespace App\Filament\Resources\Courses;

use App\Enums\AppScope;
use App\Enums\CefrLevel;
use App\Enums\CourseLevel;
use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\Pages\ListCourses;
use App\Filament\Resources\Courses\RelationManagers\CohortsRelationManager;
use App\Filament\Resources\Courses\RelationManagers\ModulesRelationManager;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\Course;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;
use UnitEnum;

class CourseResource extends Resource
{
    protected static ?string $model = Course::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Catalog;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title_en';

    public static function getModelLabel(): string
    {
        return __('Course');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Courses');
    }

    /** @return array<string, string> */
    public static function audienceOptions(): array
    {
        return ['adults' => __('Adults'), 'kids' => __('Kids'), 'all' => __('All ages')];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make(__('Content'))
                    ->columnSpan(['lg' => 2])
                    ->columns(2)
                    ->schema([
                        TextInput::make('title_en')
                            ->label(__('Title (English)'))
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, ?string $state, Set $set): void {
                                if ($operation === 'create') {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('title_ar')
                            ->label(__('Title (Arabic)'))
                            ->required()
                            ->maxLength(255)
                            ->extraInputAttributes(['dir' => 'rtl']),
                        Textarea::make('summary_en')
                            ->label(__('Summary (English)'))
                            ->maxLength(500)
                            ->rows(2),
                        Textarea::make('summary_ar')
                            ->label(__('Summary (Arabic)'))
                            ->maxLength(500)
                            ->rows(2)
                            ->extraInputAttributes(['dir' => 'rtl']),
                        Textarea::make('description_en')
                            ->label(__('Description (English)'))
                            ->rows(5),
                        Textarea::make('description_ar')
                            ->label(__('Description (Arabic)'))
                            ->rows(5)
                            ->extraInputAttributes(['dir' => 'rtl']),
                        TagsInput::make('outcomes_en')
                            ->label(__('Outcomes (English)'))
                            ->placeholder(__('Add an outcome and press Enter')),
                        TagsInput::make('outcomes_ar')
                            ->label(__('Outcomes (Arabic)'))
                            ->placeholder(__('Add an outcome and press Enter')),
                    ]),
                Section::make(__('Settings'))
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Select::make('track_id')
                            ->label(__('Track'))
                            ->relationship('track', 'name_en')
                            ->required()
                            ->preload(),
                        // F-104: which app lists the course. Left empty on create, it follows the track.
                        Select::make('app_scope')
                            ->label(__('Shown in'))
                            ->options(AppScope::class)
                            ->placeholder(__('Same as the track')),
                        Select::make('dialect_id')
                            ->label(__('Accent taught'))
                            ->relationship('dialect', 'name_en')
                            ->preload()
                            ->placeholder(__('Not accent-specific')),
                        TextInput::make('slug')
                            ->label(__('Slug'))
                            ->required()
                            ->alphaDash()
                            ->unique(ignoreRecord: true),
                        Select::make('level')
                            ->label(__('Level'))
                            ->options(CourseLevel::class)
                            ->default(CourseLevel::Beginner)
                            ->required(),
                        // F-035: the published syllabus maps each course to a CEFR level.
                        Select::make('cefr_level')
                            ->label(__('CEFR level'))
                            ->options(CefrLevel::class)
                            ->placeholder(__('Not mapped yet')),
                        // F-113: courses to complete before ordering this one (checked at checkout).
                        Select::make('prerequisites')
                            ->label(__('Complete these courses first'))
                            ->relationship('prerequisites', 'title_en', fn ($query, ?Course $record) => $query->when($record, fn ($q) => $q->whereKeyNot($record->id)))
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->columnSpanFull(),
                        // F-075: curriculum standard codes per board, shown in institution portals and OneRoster exports.
                        Repeater::make('curriculum_codes')
                            ->label(__('Curriculum codes'))
                            ->schema([
                                Select::make('board')->label(__('Curriculum board'))->options(fn (): array => array_map(fn (string $label): string => __($label), config('lisan.curriculum_boards')))->required(),
                                TextInput::make('code')->label(__('Code'))->required()->maxLength(40),
                                TextInput::make('label')->label(__('Description'))->maxLength(255),
                            ])
                            ->columns(3)
                            ->defaultItems(0)
                            ->addActionLabel(__('Add a curriculum code'))
                            ->columnSpanFull(),
                        Select::make('audience')
                            ->label(__('Audience'))
                            ->options(static::audienceOptions())
                            ->default('adults')
                            ->required(),
                        TextInput::make('duration_weeks')
                            ->label(__('Duration (weeks)'))
                            ->numeric()
                            ->minValue(1)
                            ->default(8)
                            ->required(),
                        TextInput::make('price')
                            ->label(__('Price (SAR, excl. VAT)'))
                            ->numeric()
                            ->minValue(0)
                            ->step('0.01')
                            ->prefix('SAR')
                            ->required(),
                        Toggle::make('is_published')
                            ->label(__('Published'))
                            ->live()
                            ->afterStateUpdated(fn (bool $state, Set $set) => $set('published_at', $state ? now()->toDateTimeString() : null)),
                        DateTimePicker::make('published_at')
                            ->label(__('Published at')),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                // The app's cover shape: a square for Lisan Pro, an arch for Lisan Quran.
                ViewColumn::make('cover')->label('')->view('filament.admin.course-cover'),
                TextColumn::make('title_en')
                    ->label(__('Title'))
                    ->description(fn (Course $record): string => $record->title_ar)
                    ->searchable(['title_en', 'title_ar'])
                    ->sortable(),
                TextColumn::make('track.name_en')
                    ->label(__('Track'))
                    ->badge()
                    ->color('gray')
                    ->extraAttributes(fn (Course $record): array => ['class' => 'lisan-app-cell lisan-app-cell--'.$record->track?->code]),
                TextColumn::make('app_scope')->label(__('Shown in'))->badge(),
                TextColumn::make('level')
                    ->label(__('Level'))
                    ->badge(),
                TextColumn::make('cefr_level')->label(__('CEFR level'))->badge()->placeholder('—'),
                TextColumn::make('audience')
                    ->label(__('Audience'))
                    ->formatStateUsing(fn (string $state): string => static::audienceOptions()[$state] ?? $state),
                TextColumn::make('price')
                    ->label(__('Price (excl. VAT)'))
                    ->money('SAR')
                    ->sortable(),
                TextColumn::make('cohorts_count')
                    ->label(__('Cohorts'))
                    ->counts('cohorts'),
                ToggleColumn::make('is_published')
                    ->label(__('Published')),
            ])
            ->filters([
                SelectFilter::make('track')
                    ->label(__('Track'))
                    ->relationship('track', 'name_en'),
                SelectFilter::make('app_scope')
                    ->label(__('Shown in'))
                    ->options(AppScope::class),
                SelectFilter::make('level')
                    ->label(__('Level'))
                    ->options(CourseLevel::class),
                TernaryFilter::make('is_published')
                    ->label(__('Published')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                RestoreAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ModulesRelationManager::class,
            CohortsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCourses::route('/'),
            'create' => CreateCourse::route('/create'),
            'edit' => EditCourse::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
