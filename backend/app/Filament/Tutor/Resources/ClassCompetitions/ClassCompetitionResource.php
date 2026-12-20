<?php

namespace App\Filament\Tutor\Resources\ClassCompetitions;

use App\Filament\Tutor\Resources\Assignments\AssignmentResource;
use App\Filament\Tutor\Resources\ClassCompetitions\Pages\CreateClassCompetition;
use App\Filament\Tutor\Resources\ClassCompetitions\Pages\ListClassCompetitions;
use App\Filament\Tutor\TutorScope;
use App\Models\ClassCompetition;
use App\Services\ClassCompetitionService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** F-083: teachers run competitions between their classes. Scores are points per learner; learners are never named. */
class ClassCompetitionResource extends Resource
{
    protected static ?string $model = ClassCompetition::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getModelLabel(): string
    {
        return __('Class competition');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Class competitions');
    }

    public static function getEloquentQuery(): Builder
    {
        return TutorScope::competitions(parent::getEloquentQuery());
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('title')->label(__('Title'))->required()->maxLength(255)->columnSpanFull(),
                    DateTimePicker::make('starts_at')->label(__('Starts'))->seconds(false)->required(),
                    DateTimePicker::make('ends_at')->label(__('Ends'))->seconds(false)->required()->after('starts_at'),
                    Select::make('cohorts')
                        ->label(__('Classes'))
                        ->helperText(__('Choose at least two of your classes. Each class scores its points per learner, so small classes can win.'))
                        ->multiple()
                        ->options(fn (): array => AssignmentResource::myCohortOptions())
                        ->minItems(2)
                        ->required()
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('cohorts'))
            ->defaultSort('starts_at', 'desc')
            ->columns([
                TextColumn::make('title')->label(__('Title'))->searchable(),
                TextColumn::make('starts_at')->label(__('Starts'))->dateTime()->sortable(),
                TextColumn::make('ends_at')->label(__('Ends'))->dateTime()->sortable(),
                TextColumn::make('cohorts_count')->label(__('Classes')),
            ])
            ->recordActions([
                Action::make('standings')
                    ->label(__('Standings'))
                    ->icon(Heroicon::OutlinedChartBar)
                    ->modalHeading(fn (ClassCompetition $record): string => $record->title)
                    ->modalContent(fn (ClassCompetition $record) => view('filament.tutor.competition-standings', [
                        'standings' => app(ClassCompetitionService::class)->standings($record),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('Close')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClassCompetitions::route('/'),
            'create' => CreateClassCompetition::route('/create'),
        ];
    }
}
