<?php

namespace App\Filament\Tutor\Resources\Assignments;

use App\Filament\Resources\LiveSessions\LiveSessionResource as AdminLiveSessionResource;
use App\Filament\Tutor\Resources\Assignments\Pages\CreateAssignment;
use App\Filament\Tutor\Resources\Assignments\Pages\EditAssignment;
use App\Filament\Tutor\Resources\Assignments\Pages\ListAssignments;
use App\Filament\Tutor\Resources\Assignments\RelationManagers\SubmissionsRelationManager;
use App\Filament\Tutor\TutorScope;
use App\Models\Assignment;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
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
use Illuminate\Database\Eloquent\Model;

/** F-070: tutors set assignments for their own cohorts and grade the answers. */
class AssignmentResource extends Resource
{
    protected static ?string $model = Assignment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getModelLabel(): string
    {
        return __('Assignment');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Assignments');
    }

    public static function getEloquentQuery(): Builder
    {
        return TutorScope::assignments(parent::getEloquentQuery());
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /** @return array<int, string> */
    public static function myCohortOptions(): array
    {
        return AdminLiveSessionResource::cohortOptions(TutorScope::cohortQuery());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('cohort_id')
                        ->label(__('Cohort'))
                        ->options(fn (): array => static::myCohortOptions())
                        ->in(fn (): array => array_keys(static::myCohortOptions()))
                        ->searchable()
                        ->required()
                        ->disabledOn('edit'),
                    TextInput::make('title')->label(__('Title'))->required()->maxLength(255),
                    Textarea::make('instructions')->label(__('Instructions'))->rows(6)->required()->maxLength(10000)->columnSpanFull(),
                    DateTimePicker::make('due_at')->label(__('Due'))->seconds(false),
                    TextInput::make('max_score')->label(__('Out of'))->numeric()->minValue(1)->maxValue(1000)->default(100)->required(),
                    Toggle::make('is_published')->label(__('Visible to learners'))->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('cohort.course')->withCount([
                'submissions',
                'submissions as ungraded_count' => fn (Builder $q) => $q->whereNull('graded_at'),
            ]))
            ->defaultSort('due_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label(__('Title'))
                    ->description(fn (Assignment $record): string => ($record->cohort?->course?->tr('title') ?? '').' · '.($record->cohort?->name ?? ''))
                    ->searchable(),
                TextColumn::make('due_at')->label(__('Due'))->dateTime()->sortable()->placeholder('—'),
                TextColumn::make('submissions_count')->label(__('Handed in')),
                TextColumn::make('ungraded_count')->label(__('To grade'))->badge()->color(fn (int $state): string => $state > 0 ? 'warning' : 'gray'),
                IconColumn::make('is_published')->label(__('Visible'))->boolean(),
            ])
            ->filters([
                SelectFilter::make('cohort_id')->label(__('Cohort'))->options(fn (): array => static::myCohortOptions()),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [SubmissionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAssignments::route('/'),
            'create' => CreateAssignment::route('/create'),
            'edit' => EditAssignment::route('/{record}/edit'),
        ];
    }
}
