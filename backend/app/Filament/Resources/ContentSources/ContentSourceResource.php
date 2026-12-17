<?php

namespace App\Filament\Resources\ContentSources;

use App\Enums\QuranDataKind;
use App\Filament\Resources\ContentSources\Pages\ListContentSources;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\AuditLog;
use App\Models\BoardResolution;
use App\Models\ContentSource;
use App\Services\QaidaRecordingService;
use App\Services\QuranDataImporter;
use App\Services\QuranImportRefused;
use App\Support\Qaida;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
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
                // Import without a server command (staging and live): only for an approved source with a written licence.
                Action::make('importData')
                    ->label(__('Import data file'))
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->visible(fn (ContentSource $record): bool => $record->isUsable() && QuranDataKind::tryFrom($record->kind)?->isImportable() === true)
                    ->schema([
                        FileUpload::make('file')->label(__('JSON data file'))->disk('local')->directory('quran-imports')->visibility('private')
                            ->acceptedFileTypes(['application/json', 'text/plain'])->maxSize(51200)->required()
                            ->helperText(__('The same file the quran:import commands take: an "edition" object and a "rows" list.')),
                        Toggle::make('dry_run')->label(__('Check only, write nothing')),
                    ])
                    ->action(fn (ContentSource $record, array $data) => self::runImport($record, (bool) ($data['dry_run'] ?? false),
                        fn (QuranDataImporter $importer, bool $dry): array => $importer->import(QuranDataKind::from($record->kind), $record, Storage::disk('local')->path((string) $data['file']), auth()->user(), $dry))),
                Action::make('importRecitationPattern')
                    ->label(__('Import recitation from a link pattern'))
                    ->icon(Heroicon::OutlinedSpeakerWave)
                    ->visible(fn (ContentSource $record): bool => $record->isUsable() && $record->kind === QuranDataKind::Recitation->value)
                    ->schema([
                        TextInput::make('code')->label(__('Edition code'))->required()->maxLength(60)->alphaDash()->placeholder('alafasy-128'),
                        TextInput::make('name')->label(__('Reciter and edition name'))->required()->maxLength(200)->placeholder('Mishary Alafasy (128 kbps)'),
                        TextInput::make('pattern')->label(__('Link pattern'))->required()->maxLength(300)
                            ->placeholder('https://example.org/recitation/{surah}{ayah}.mp3')
                            ->helperText(__('One file per verse. {surah} and {ayah} become three-digit numbers, for example 001001 for the first verse.')),
                        Toggle::make('dry_run')->label(__('Check only, write nothing')),
                    ])
                    ->action(fn (ContentSource $record, array $data) => self::runImport($record, (bool) ($data['dry_run'] ?? false),
                        fn (QuranDataImporter $importer, bool $dry): array => $importer->importRecitationPattern($record, (string) $data['code'], (string) $data['name'], (string) $data['pattern'], auth()->user(), $dry))),
                // Qaida recordings made by a tutor in the tutor panel: the board listens here, then they are published.
                Action::make('listenQaidaRecordings')
                    ->label(__('Listen to the recordings'))
                    ->icon(Heroicon::OutlinedPlay)
                    ->visible(fn (ContentSource $record): bool => $record->qaidaSubmission !== null)
                    ->modalHeading(fn (ContentSource $record): string => $record->name)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('Close'))
                    ->modalContent(fn (ContentSource $record) => view('filament.admin.qaida-submission', [
                        'steps' => Qaida::lessons(),
                        'clips' => collect($record->qaidaSubmission->clips)->map(fn (string $p): string => Storage::disk('local')->temporaryUrl($p, now()->addHours(2)))->all(),
                        'verdicts' => $record->qaidaSubmission->itemVerdicts(),
                    ])),
                Action::make('publishQaidaRecordings')
                    ->label(__('Publish to kids Qaida'))
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->visible(fn (ContentSource $record): bool => $record->isUsable() && $record->qaidaSubmission !== null && $record->qaidaSubmission->published_at === null)
                    ->schema([Toggle::make('dry_run')->label(__('Check only, write nothing'))])
                    ->action(fn (ContentSource $record, array $data) => self::runImport($record, (bool) ($data['dry_run'] ?? false),
                        fn (QuranDataImporter $importer, bool $dry): array => app(QaidaRecordingService::class)->publish($record->qaidaSubmission, auth()->user(), $dry))),
                // Qaida clips straight from the teacher (no outside hosting): each file named after its item key.
                Action::make('uploadQaidaAudio')
                    ->label(__('Upload Qaida audio'))
                    ->icon(Heroicon::OutlinedMusicalNote)
                    ->visible(fn (ContentSource $record): bool => $record->isUsable() && $record->kind === QuranDataKind::QaidaAudio->value)
                    ->schema([
                        TextInput::make('code')->label(__('Edition code'))->required()->maxLength(60)->alphaDash()->placeholder('qaida-teacher-2026'),
                        TextInput::make('name')->label(__('Teacher and recording name'))->required()->maxLength(200),
                        FileUpload::make('clips')->label(__('Audio clips'))->multiple()->maxFiles(250)->maxSize(5120)
                            ->disk('local')->directory('qaida-audio-uploads')->visibility('private')->preserveFilenames(false)->storeFileNamesIn('clip_names')
                            ->acceptedFileTypes(['audio/mpeg', 'audio/mp3', 'audio/mp4', 'audio/x-m4a', 'audio/aac', 'audio/wav', 'audio/x-wav', 'audio/ogg'])
                            ->required()
                            ->helperText(__('Name each file after its Qaida item, for example letters.02.mp3 (see docs/Qaida Recording List.csv). Upload the whole set at once: it replaces any earlier upload of this edition, and items without a clip stay silent.')),
                        Toggle::make('dry_run')->label(__('Check only, write nothing')),
                    ])
                    ->action(fn (ContentSource $record, array $data) => self::runImport($record, (bool) ($data['dry_run'] ?? false),
                        fn (QuranDataImporter $importer, bool $dry): array => $importer->importQaidaUploads($record, (string) $data['code'], (string) $data['name'],
                            collect((array) $data['clips'])->mapWithKeys(fn (string $p): array => [$p => (string) ($data['clip_names'][$p] ?? basename($p))])->all(), auth()->user(), $dry))),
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

    /** Runs an import and reports the result (or the first problems found) as a notification. */
    private static function runImport(ContentSource $source, bool $dryRun, callable $run): void
    {
        try {
            $result = $run(app(QuranDataImporter::class), $dryRun);
            Notification::make()->success()
                ->title($dryRun ? __('Checked: :rows rows are ready to import.', ['rows' => $result['rows']]) : __('Imported :rows rows.', ['rows' => $result['rows']]))
                ->send();
        } catch (QuranImportRefused $e) {
            Notification::make()->danger()->title(__('Import refused'))->body(implode("\n", array_slice($e->problems, 0, 5)))->persistent()->send();
        }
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
