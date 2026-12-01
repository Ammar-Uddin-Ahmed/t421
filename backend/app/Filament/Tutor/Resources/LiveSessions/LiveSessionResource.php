<?php

namespace App\Filament\Tutor\Resources\LiveSessions;

use App\Enums\LiveSessionStatus;
use App\Filament\Resources\LiveSessions\LiveSessionResource as AdminLiveSessionResource;
use App\Filament\Support\LiveSessionActions;
use App\Filament\Support\StatusColor;
use App\Filament\Tutor\Resources\LiveSessions\Pages\CreateLiveSession;
use App\Filament\Tutor\Resources\LiveSessions\Pages\EditLiveSession;
use App\Filament\Tutor\Resources\LiveSessions\Pages\ListLiveSessions;
use App\Filament\Tutor\TutorScope;
use App\Models\LiveSession;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class LiveSessionResource extends Resource
{
    protected static ?string $model = LiveSession::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedVideoCamera;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getModelLabel(): string
    {
        return __('Live session');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Live sessions');
    }

    public static function getEloquentQuery(): Builder
    {
        return TutorScope::liveSessions(parent::getEloquentQuery());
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
        return $schema
            ->components([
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
                        TextInput::make('title')
                            ->label(__('Title'))
                            ->required()
                            ->maxLength(255),
                        DateTimePicker::make('starts_at')
                            ->label(__('Starts at'))
                            ->seconds(false)
                            ->required(),
                        TextInput::make('duration_minutes')
                            ->label(__('Duration (minutes)'))
                            ->numeric()
                            ->minValue(15)
                            ->maxValue(240)
                            ->default(60)
                            ->required(),
                        Textarea::make('agenda')
                            ->label(__('Agenda'))
                            ->rows(4)
                            ->columnSpanFull(),
                        TextInput::make('recording_url')
                            ->label(__('Recording URL'))
                            ->url()
                            ->maxLength(255)
                            ->helperText(__('Paste the recording link after the class so students can rewatch it.'))
                            ->visibleOn('edit')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('cohort.course'))
            ->defaultSort('starts_at')
            ->columns([
                TextColumn::make('title')
                    ->label(__('Title'))
                    ->description(fn (LiveSession $record): string => ($record->cohort?->course?->tr('title') ?? '').' · '.($record->cohort?->name ?? ''))
                    ->searchable(),
                TextColumn::make('starts_at')
                    ->label(__('Starts at'))
                    ->dateTime()
                    ->sortable()
                    ->description(fn (LiveSession $record): string => $record->starts_at->diffForHumans()),
                TextColumn::make('duration_minutes')
                    ->label(__('Minutes')),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn ($state): string => StatusColor::for($state)),
                TextColumn::make('attendances_count')
                    ->label(__('Attendees'))
                    ->counts('attendances'),
                TextColumn::make('recording_url')
                    ->label(__('Recording'))
                    ->formatStateUsing(fn (): string => __('Open'))
                    ->url(fn (LiveSession $record): ?string => $record->recording_url, shouldOpenInNewTab: true)
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->filters([
                Filter::make('upcoming')
                    ->label(__('Upcoming only'))
                    ->query(fn (Builder $query): Builder => $query->where('starts_at', '>=', now()->subHours(2)))
                    ->default(),
                SelectFilter::make('cohort_id')
                    ->label(__('Cohort'))
                    ->options(fn (): array => static::myCohortOptions()),
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(LiveSessionStatus::class),
            ])
            ->recordActions([
                LiveSessionActions::join(),
                LiveSessionActions::start(),
                LiveSessionActions::end(),
                LiveSessionActions::reopen(),
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('cancel')
                        ->label(__('Cancel session'))
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(fn (LiveSession $record): bool => $record->status === LiveSessionStatus::Scheduled)
                        ->action(function (LiveSession $record): void {
                            $record->update(['status' => LiveSessionStatus::Cancelled]);

                            Notification::make()->title(__('Session cancelled'))->success()->send();
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLiveSessions::route('/'),
            'create' => CreateLiveSession::route('/create'),
            'edit' => EditLiveSession::route('/{record}/edit'),
        ];
    }
}
