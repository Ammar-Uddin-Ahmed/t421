<?php

namespace App\Filament\Resources\BoardResolutions;

use App\Filament\Resources\BoardResolutions\Pages\ListBoardResolutions;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\AuditLog;
use App\Models\BoardResolution;
use App\Models\ScholarProfile;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Board decisions (sources, content policy, charter) recorded from the written minutes. Append-only: a change is a new
 * resolution. The software records decisions; it never makes them.
 */
class BoardResolutionResource extends Resource
{
    protected static ?string $model = BoardResolution::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Board;

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('Board resolution');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Board resolutions');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('decided_on', 'desc')
            ->columns([
                TextColumn::make('reference')->label(__('Reference'))->searchable(),
                TextColumn::make('decided_on')->label(__('Decided'))->date(),
                TextColumn::make('kind')->label(__('Kind'))->badge(),
                TextColumn::make('title')->label(__('Title'))->wrap(),
                TextColumn::make('minutes_reference')->label(__('Minutes'))->limit(40),
            ]);
    }

    public static function recordAction(): Action
    {
        $scholars = fn (): array => ScholarProfile::query()->whereNotNull('board_role')->where('verification_status', ScholarProfile::VERIFIED)->pluck('display_name', 'id')->all();

        return Action::make('record')
            ->label(__('Record a resolution'))
            ->schema([
                TextInput::make('reference')->label(__('Reference'))->default(fn (): string => self::newReference())->readOnly()->required()->unique(BoardResolution::class, 'reference')->maxLength(40),
                Select::make('kind')->label(__('Kind'))->required()->options(['sources' => __('Approved sources'), 'content_policy' => __('Content policy'), 'charter' => __('Charter'), 'other' => __('Other')]),
                TextInput::make('title')->label(__('Title'))->required()->maxLength(200),
                Textarea::make('summary')->label(__('Decision as minuted'))->required()->maxLength(5000),
                DatePicker::make('decided_on')->label(__('Decided on'))->required()->maxDate(now()),
                Select::make('for')->label(__('Voted for'))->multiple()->options($scholars),
                Select::make('against')->label(__('Voted against'))->multiple()->options($scholars),
                Select::make('abstain')->label(__('Abstained'))->multiple()->options($scholars),
                TextInput::make('minutes_reference')->label(__('Where the signed minutes are kept'))->required()->maxLength(300),
            ])
            ->action(function (array $data): void {
                $resolution = BoardResolution::query()->create([
                    ...collect($data)->only(['reference', 'kind', 'title', 'summary', 'decided_on', 'minutes_reference'])->all(),
                    'votes' => ['for' => $data['for'] ?? [], 'against' => $data['against'] ?? [], 'abstain' => $data['abstain'] ?? []],
                    'recorded_by' => auth()->id(),
                ]);
                AuditLog::record(auth()->user(), 'board.resolution_recorded', $resolution);
                Notification::make()->success()->title(__('Resolution recorded.'))->send();
            });
    }

    /**
     * A five-character uppercase alphanumeric reference not yet used by any resolution.
     */
    public static function newReference(): string
    {
        do {
            $reference = strtoupper(Str::random(5));
        } while (BoardResolution::query()->where('reference', $reference)->exists());

        return $reference;
    }

    public static function getPages(): array
    {
        return ['index' => ListBoardResolutions::route('/')];
    }
}
