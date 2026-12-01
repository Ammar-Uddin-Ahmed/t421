<?php

namespace App\Filament\Resources\LiveSessions;

use App\Enums\LiveSessionStatus;
use App\Filament\Resources\LiveSessions\Pages\CreateLiveSession;
use App\Filament\Resources\LiveSessions\Pages\EditLiveSession;
use App\Filament\Resources\LiveSessions\Pages\ListLiveSessions;
use App\Filament\Support\AdminNavigationGroup;
use App\Filament\Support\LiveSessionActions;
use App\Filament\Support\StatusColor;
use App\Models\Cohort;
use App\Models\LiveSession;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class LiveSessionResource extends Resource
{
    protected static ?string $model = LiveSession::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedVideoCamera;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Delivery;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getModelLabel(): string
    {
        return __('Live session');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Live sessions');
    }

    /**
     * @param  Builder<Cohort>|null  $cohorts
     * @return array<int, string>
     */
    public static function cohortOptions(?Builder $cohorts = null): array
    {
        return ($cohorts ?? Cohort::query())
            ->with('course:id,title_en')
            ->orderByDesc('starts_on')
            ->get()
            ->mapWithKeys(fn (Cohort $cohort): array => [$cohort->id => ($cohort->course?->title_en ?? '—').' · '.$cohort->name])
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
                        Select::make('cohort_id')
                            ->label(__('Cohort'))
                            ->options(fn (): array => static::cohortOptions())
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
                            ->default(60)
                            ->required(),
                        Textarea::make('agenda')
                            ->label(__('Agenda'))
                            ->rows(4)
                            ->columnSpanFull(),
                        Select::make('status')
                            ->label(__('Status'))
                            ->options(LiveSessionStatus::class)
                            ->visibleOn('edit'),
                        TextInput::make('recording_url')
                            ->label(__('Recording URL'))
                            ->url()
                            ->maxLength(255)
                            ->visibleOn('edit'),
                        TextInput::make('join_url')
                            ->label(__('Join URL'))
                            ->url()
                            ->maxLength(255)
                            ->visibleOn('edit'),
                        TextInput::make('host_url')
                            ->label(__('Host URL'))
                            ->url()
                            ->maxLength(255)
                            ->visibleOn('edit'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['cohort.course', 'tutor']))
            ->defaultSort('starts_at')
            ->columns([
                TextColumn::make('title')
                    ->label(__('Title'))
                    ->description(fn (LiveSession $record): string => ($record->cohort?->course?->title_en ?? '').' · '.($record->cohort?->name ?? ''))
                    ->searchable(),
                TextColumn::make('tutor.name')
                    ->label(__('Tutor'))
                    ->placeholder('—'),
                TextColumn::make('starts_at')
                    ->label(__('Starts at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('duration_minutes')
                    ->label(__('Minutes')),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn ($state): string => StatusColor::for($state)),
                TextColumn::make('attendances_count')
                    ->label(__('Attendees'))
                    ->counts('attendances')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(LiveSessionStatus::class),
                SelectFilter::make('cohort_id')
                    ->label(__('Cohort'))
                    ->options(fn (): array => static::cohortOptions())
                    ->searchable(),
                Filter::make('upcoming')
                    ->label(__('Upcoming only'))
                    ->query(fn (Builder $query): Builder => $query->where('starts_at', '>=', now()->subHours(2)))
                    ->default(),
            ])
            ->recordActions([
                LiveSessionActions::join(),
                LiveSessionActions::start(),
                LiveSessionActions::end(),
                LiveSessionActions::reopen(),
                ActionGroup::make([
                    EditAction::make(),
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
