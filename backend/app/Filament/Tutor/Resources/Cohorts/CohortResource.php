<?php

namespace App\Filament\Tutor\Resources\Cohorts;

use App\Enums\CohortStatus;
use App\Filament\Support\StatusColor;
use App\Filament\Tutor\Resources\Cohorts\Pages\ListCohorts;
use App\Filament\Tutor\Resources\Cohorts\Pages\ViewCohort;
use App\Filament\Tutor\Resources\Cohorts\RelationManagers\StudentsRelationManager;
use App\Filament\Tutor\TutorScope;
use App\Models\Cohort;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CohortResource extends Resource
{
    protected static ?string $model = Cohort::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $slug = 'my-cohorts';

    public static function getNavigationLabel(): string
    {
        return __('My cohorts');
    }

    public static function getModelLabel(): string
    {
        return __('Cohort');
    }

    public static function getPluralModelLabel(): string
    {
        return __('My cohorts');
    }

    public static function getEloquentQuery(): Builder
    {
        return TutorScope::cohorts(parent::getEloquentQuery());
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('course.title_en')
                            ->label(__('Course'))
                            ->state(fn (Cohort $record): ?string => $record->course?->tr('title')),
                        TextEntry::make('name')->label(__('Cohort')),
                        TextEntry::make('status')->label(__('Status'))->badge()->color(fn ($state): string => StatusColor::for($state)),
                        TextEntry::make('schedule')->label(__('Schedule'))->state(fn (Cohort $record): string => $record->scheduleLabel()),
                        TextEntry::make('starts_on')->label(__('Starts on'))->date(),
                        TextEntry::make('ends_on')->label(__('Ends on'))->date()->placeholder('—'),
                        TextEntry::make('seats')
                            ->label(__('Students'))
                            ->state(fn (Cohort $record): string => $record->activeEnrollments()->count().' / '.$record->capacity),
                        TextEntry::make('average_progress')
                            ->label(__('Average progress'))
                            ->state(fn (Cohort $record): string => round((float) $record->activeEnrollments()->avg('progress_percent')).'%'),
                        TextEntry::make('next_session')
                            ->label(__('Next live session'))
                            ->state(fn (Cohort $record): ?string => $record->liveSessions()->upcoming()->first()?->starts_at?->timezone($record->timezone)->isoFormat('llll'))
                            ->placeholder('—'),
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
                    ->description(fn (Cohort $record): ?string => $record->course?->tr('title'))
                    ->searchable(),
                TextColumn::make('tutor.name')
                    ->label(__('Tutor'))
                    ->visible(fn (): bool => TutorScope::seesEverything()),
                TextColumn::make('schedule')
                    ->label(__('Schedule'))
                    ->state(fn (Cohort $record): string => $record->scheduleLabel()),
                TextColumn::make('starts_on')
                    ->label(__('Starts on'))
                    ->date()
                    ->sortable(),
                TextColumn::make('active_enrollments_count')
                    ->label(__('Students'))
                    ->counts('activeEnrollments')
                    ->formatStateUsing(fn (int $state, Cohort $record): string => $state.' / '.$record->capacity),
                TextColumn::make('active_enrollments_avg_progress_percent')
                    ->label(__('Avg. progress'))
                    ->avg('activeEnrollments', 'progress_percent')
                    ->formatStateUsing(fn ($state): string => round((float) $state).'%'),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn ($state): string => StatusColor::for($state)),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(CohortStatus::class),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            StudentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCohorts::route('/'),
            'view' => ViewCohort::route('/{record}'),
        ];
    }
}
