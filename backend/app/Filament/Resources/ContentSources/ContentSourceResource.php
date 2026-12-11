<?php

namespace App\Filament\Resources\ContentSources;

use App\Enums\QuranDataKind;
use App\Filament\Resources\ContentSources\Pages\ListContentSources;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\AuditLog;
use App\Models\BoardResolution;
use App\Models\ContentSource;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Sources of religious content and their licences. A source becomes usable only when a board resolution approves it
 * AND its licence is confirmed in writing (ground rule 3); both are recorded with their references.
 */
class ContentSourceResource extends Resource
{
    protected static ?string $model = ContentSource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Board;

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('Content source');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Content sources');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('Source'))->searchable()->wrap(),
                TextColumn::make('kind')->label(__('Kind'))->badge(),
                TextColumn::make('edition')->label(__('Edition'))->placeholder('—'),
                TextColumn::make('licence_name')->label(__('Licence'))->placeholder('—'),
                IconColumn::make('licence_confirmed_at')->label(__('Licence in writing'))->boolean(fn ($state): bool => $state !== null),
                TextColumn::make('resolution.reference')->label(__('Board resolution'))->placeholder('—'),
                TextColumn::make('status')->label(__('Status'))->badge(),
            ])
            ->recordActions([
                Action::make('confirmLicence')
                    ->label(__('Confirm licence in writing'))
                    ->visible(fn (ContentSource $record): bool => $record->licence_confirmed_at === null)
                    ->schema([TextInput::make('licence_reference')->label(__('Where the written permission is kept'))->required()->maxLength(300)])
                    ->action(function (ContentSource $record, array $data): void {
                        $record->forceFill(['licence_reference' => $data['licence_reference'], 'licence_confirmed_at' => now()])->save();
                        AuditLog::record(auth()->user(), 'source.licence_confirmed', $record, ['reference' => $data['licence_reference']]);
                        Notification::make()->success()->title(__('Licence recorded.'))->send();
                    }),
                Action::make('approve')
                    ->label(__('Approve by board resolution'))
                    ->color('success')
                    ->visible(fn (ContentSource $record): bool => $record->status !== 'approved')
                    ->schema([Select::make('board_resolution_id')->label(__('Resolution'))->required()->options(fn (): array => BoardResolution::query()->where('kind', 'sources')->pluck('reference', 'id')->all())])
                    ->action(function (ContentSource $record, array $data): void {
                        $record->forceFill(['status' => 'approved', 'board_resolution_id' => $data['board_resolution_id']])->save();
                        AuditLog::record(auth()->user(), 'source.approved', $record, ['resolution' => $data['board_resolution_id']]);
                        Notification::make()->success()->title(__('Source approved.'))->send();
                    }),
                Action::make('withdraw')
                    ->label(__('Withdraw'))
                    ->color('danger')
                    ->visible(fn (ContentSource $record): bool => $record->status === 'approved')
                    ->requiresConfirmation()
                    ->action(function (ContentSource $record): void {
                        $record->forceFill(['status' => 'withdrawn'])->save();
                        AuditLog::record(auth()->user(), 'source.withdrawn', $record);
                    }),
            ]);
    }

    public static function proposeAction(): Action
    {
        return Action::make('propose')
            ->label(__('Propose a source'))
            ->schema([
                Select::make('kind')->label(__('Kind'))->required()->options(['quran_text' => __('Quran text'), 'translation' => __('Translation'), 'tafsir' => __('Tafsir'), 'hadith_collection' => __('Hadith collection'), 'recitation_audio' => __('Recitation audio'), ...QuranDataKind::options(), 'book' => __('Book'), 'other' => __('Other')]),
                TextInput::make('name')->label(__('Name'))->required()->maxLength(200),
                TextInput::make('author')->label(__('Author, translator or reciter'))->maxLength(200),
                TextInput::make('edition')->label(__('Edition or version'))->maxLength(120),
                TextInput::make('language')->label(__('Language code'))->maxLength(10),
                TextInput::make('licence_name')->label(__('Licence'))->maxLength(150),
                TextInput::make('licence_url')->label(__('Licence link'))->url()->maxLength(300),
                Textarea::make('attribution')->label(__('Attribution shown to learners'))->required()->maxLength(1000),
            ])
            ->action(function (array $data): void {
                $source = ContentSource::query()->create($data);
                AuditLog::record(auth()->user(), 'source.proposed', $source);
                Notification::make()->success()->title(__('Source proposed. It needs a board resolution and a written licence before use.'))->send();
            });
    }

    public static function getPages(): array
    {
        return ['index' => ListContentSources::route('/')];
    }
}
