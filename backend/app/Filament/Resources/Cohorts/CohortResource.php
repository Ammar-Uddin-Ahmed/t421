<?php

namespace App\Filament\Resources\Cohorts;

use App\Enums\CohortAudience;
use App\Enums\CohortStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Cohorts\Pages\CreateCohort;
use App\Filament\Resources\Cohorts\Pages\EditCohort;
use App\Filament\Resources\Cohorts\Pages\ListCohorts;
use App\Filament\Resources\Cohorts\Pages\ViewCohort;
use App\Filament\Resources\Cohorts\RelationManagers\EnrollmentsRelationManager;
use App\Filament\Resources\Cohorts\RelationManagers\LiveSessionsRelationManager;
use App\Filament\Support\AdminNavigationGroup;
use App\Filament\Support\StatusColor;
use App\Models\AcademicYear;
use App\Models\Cohort;
use App\Models\GradeProgramme;
use App\Services\LiveSessionService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Carbon;
use UnitEnum;

class CohortResource extends Resource
{
    protected static ?string $model = Cohort::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Delivery;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('Cohort');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Cohorts');
    }

    /** @return array<int, string> */
    public static function weekdayOptions(): array
    {
        $sunday = Carbon::now()->startOfWeek(Carbon::SUNDAY)->locale(app()->getLocale());

        return collect(range(0, 6))
            ->mapWithKeys(fn (int $day): array => [$day => $sunday->copy()->addDays($day)->dayName])
            ->all();
    }

    public static function generateSessionsAction(): Action
    {
        return Action::make('generateSessions')
            ->label(__('Generate weekly sessions'))
            ->icon(Heroicon::OutlinedCalendarDays)
            ->color('primary')
            ->requiresConfirmation()
            ->modalDescription(__('Creates one live session per week for the course duration. Weeks that already have a session are skipped.'))
            ->action(function (Cohort $record): void {
                $created = app(LiveSessionService::class)->generateWeeklySessions($record);

                Notification::make()
                    ->title(__(':count sessions created', ['count' => $created]))
                    ->success()
                    ->send();
            });
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Cohort'))
                    ->columns(2)
                    ->schema([
                        Select::make('course_id')
                            ->label(__('Course'))
                            ->relationship('course', 'title_en')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('tutor_id')
                            ->label(__('Tutor'))
                            ->relationship('tutor', 'name', fn (Builder $query) => $query->where('role', UserRole::Tutor))
                            ->searchable()
                            ->preload(),
                        // F-072: cohorts run for a school or employer show in that institution's portal.
                        Select::make('institution_id')
                            ->label(__('Institution'))
                            ->relationship('institution', 'name_en')
                            ->searchable()
                            ->preload()
                            ->placeholder(__('None (open to the public)'))
                            ->live(),
                        // F-112: the classroom's academic year and grade programme, from the chosen institution.
                        Select::make('academic_year_id')
                            ->label(__('Academic year'))
                            ->options(fn (Get $get): array => AcademicYear::query()->where('institution_id', $get('institution_id'))->orderByDesc('starts_on')->pluck('name', 'id')->all())
                            ->visible(fn (Get $get): bool => filled($get('institution_id')))
                            ->placeholder(__('None')),
                        Select::make('grade_programme_id')
                            ->label(__('Grade or programme'))
                            ->options(fn (Get $get): array => GradeProgramme::query()->where('institution_id', $get('institution_id'))->orderBy('sort')->pluck('name_en', 'id')->all())
                            ->visible(fn (Get $get): bool => filled($get('institution_id')))
                            ->placeholder(__('None')),
                        TextInput::make('name')
                            ->label(__('Name'))
                            ->placeholder('Jan 2027 · Evening')
                            ->required()
                            ->maxLength(255),
                        Select::make('status')
                            ->label(__('Status'))
                            ->options(CohortStatus::class)
                            ->default(CohortStatus::Open)
                            ->required(),
                        TextInput::make('capacity')
                            ->label(__('Capacity'))
                            ->numeric()
                            ->minValue(1)
                            ->default(20)
                            ->required(),
                        // F-076: men-only or women-only groups. Learners state their gender only to join one.
                        Select::make('audience')
                            ->label(__('Group'))
                            ->options(CohortAudience::class)
                            ->default(CohortAudience::Mixed)
                            ->required(),
                    ]),
                Section::make(__('Schedule'))
                    ->columns(3)
                    ->schema([
                        DatePicker::make('starts_on')
                            ->label(__('Starts on'))
                            ->required(),
                        DatePicker::make('ends_on')
                            ->label(__('Ends on'))
                            ->afterOrEqual('starts_on'),
                        TextInput::make('timezone')
                            ->label(__('Timezone'))
                            ->default('Asia/Riyadh')
                            ->required(),
                        Select::make('weekly_day')
                            ->label(__('Weekly day'))
                            ->options(fn (): array => static::weekdayOptions())
                            ->required(),
                        TimePicker::make('weekly_time')
                            ->label(__('Weekly time'))
                            ->seconds(false)
                            ->required(),
                        TextInput::make('session_minutes')
                            ->label(__('Session length (minutes)'))
                            ->numeric()
                            ->minValue(15)
                            ->default(60)
                            ->required(),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Cohort'))
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('name')->label(__('Name')),
                        TextEntry::make('course.title_en')->label(__('Course')),
                        TextEntry::make('tutor.name')->label(__('Tutor'))->placeholder('—'),
                        TextEntry::make('status')->label(__('Status'))->badge()->color(fn ($state): string => StatusColor::for($state)),
                        TextEntry::make('starts_on')->label(__('Starts on'))->date(),
                        TextEntry::make('ends_on')->label(__('Ends on'))->date()->placeholder('—'),
                        TextEntry::make('schedule')->label(__('Schedule'))->state(fn (Cohort $record): string => $record->scheduleLabel()),
                        TextEntry::make('session_minutes')->label(__('Session length (minutes)')),
                        TextEntry::make('seats')
                            ->label(__('Seats used'))
                            ->state(fn (Cohort $record): string => $record->activeEnrollments()->count().' / '.$record->capacity),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['course', 'tutor']))
            ->defaultSort('starts_on', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label(__('Cohort'))
                    ->description(fn (Cohort $record): ?string => $record->course?->title_en)
                    ->searchable(),
                TextColumn::make('tutor.name')
                    ->label(__('Tutor'))
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('starts_on')
                    ->label(__('Starts on'))
                    ->date()
                    ->sortable(),
                TextColumn::make('schedule')
                    ->label(__('Schedule'))
                    ->state(fn (Cohort $record): string => $record->scheduleLabel())
                    ->toggleable(),
                TextColumn::make('active_enrollments_count')
                    ->label(__('Seats'))
                    ->counts('activeEnrollments')
                    ->formatStateUsing(fn (int $state, Cohort $record): string => $state.' / '.$record->capacity)
                    ->color(fn (int $state, Cohort $record): string => $state >= $record->capacity ? 'danger' : 'gray'),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn ($state): string => StatusColor::for($state)),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(CohortStatus::class),
                SelectFilter::make('course')
                    ->label(__('Course'))
                    ->relationship('course', 'title_en'),
                SelectFilter::make('tutor')
                    ->label(__('Tutor'))
                    ->relationship('tutor', 'name', fn (Builder $query) => $query->where('role', UserRole::Tutor)),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                ActionGroup::make([
                    static::generateSessionsAction(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            EnrollmentsRelationManager::class,
            LiveSessionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCohorts::route('/'),
            'create' => CreateCohort::route('/create'),
            'view' => ViewCohort::route('/{record}'),
            'edit' => EditCohort::route('/{record}/edit'),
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
