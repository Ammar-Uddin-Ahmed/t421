<?php

namespace App\Filament\Resources\ContentImports;

use App\Enums\ContentArea;
use App\Filament\Resources\ContentImports\Pages\ListContentImports;
use App\Filament\Support\AdminNavigationGroup;
use App\Livewire\BackgroundWork;
use App\Models\ContentImport;
use App\Services\HadeethEncClient;
use App\Services\HadithImporter;
use App\Services\QuranTranslationFetcher;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;
use Livewire\Component as LivewireComponent;
use RuntimeException;
use UnitEnum;

/**
 * Content imports (F-063, ground rule 3): hadith files, HadeethEnc fetches and QuranEnc Quran translations, with what each
 * added, skipped and could not use. Hadith go through HadithImporter and scholars approve each one; Quran translations go
 * through QuranTranslationFetcher and are checked ayah by ayah against the Tanzil text.
 */
class ContentImportResource extends Resource
{
    protected static ?string $model = ContentImport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Board;

    protected static ?int $navigationSort = 6;

    public static function getModelLabel(): string
    {
        return __('content_imports.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('content_imports.plural');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['source', 'uploader']))
            ->defaultSort('created_at', 'desc')
            ->poll('5s')
            ->columns([
                TextColumn::make('created_at')->label(__('content_imports.uploaded'))->dateTime(),
                TextColumn::make('uploader.name')->label(__('content_imports.uploaded_by'))->placeholder('—'),
                TextColumn::make('source.name')->label(__('content_imports.source')),
                TextColumn::make('file_name')->label(__('content_imports.file_name'))->wrap(),
                TextColumn::make('area')->label(__('content_imports.area'))->badge()
                    ->state(fn (ContentImport $record): string => $record->origin === ContentImport::ORIGIN_QURANENC
                        ? __('content_imports.quran_translation')
                        : (ContentArea::tryFrom((string) ($record->options['area'] ?? ''))?->getLabel() ?? ContentArea::Hadith->getLabel())),
                TextColumn::make('status')->label(__('content_imports.status'))->badge()
                    ->formatStateUsing(fn (string $state): string => __("content_imports.statuses.{$state}"))
                    ->color(fn (string $state): string => match ($state) {
                        ContentImport::STATUS_DONE => 'success',
                        ContentImport::STATUS_FAILED => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('total_rows')->label(__('content_imports.rows'))->numeric(),
                TextColumn::make('created_count')->label(__('content_imports.created'))->numeric(),
                TextColumn::make('skipped_count')->label(__('content_imports.skipped'))->numeric(),
                TextColumn::make('failed_count')->label(__('content_imports.failed'))->numeric()
                    ->color(fn (int $state): ?string => $state > 0 ? 'danger' : null),
                TextColumn::make('error')->label(__('content_imports.why_failed'))->placeholder('—')
                    ->formatStateUsing(fn (string $state): string => __("content_imports.errors.{$state}")),
            ])
            ->recordActions([
                Action::make('problems')
                    ->label(__('content_imports.problems'))
                    ->color('danger')
                    ->visible(fn (ContentImport $record): bool => $record->failed_count > 0)
                    ->modalHeading(fn (ContentImport $record): string => $record->file_name)
                    ->modalSubmitAction(false)
                    ->schema(fn (ContentImport $record): array => collect((array) $record->row_errors)->map(fn (array $error, int $i): TextEntry => TextEntry::make("row_error_{$i}")
                        ->label(__('content_imports.row').' '.$error['row'].($error['reference'] !== '' ? ' · '.$error['reference'] : ''))
                        ->state(__("content_imports.row_errors.{$error['code']}").(isset($error['message']) ? ': '.$error['message'] : '')))->all()),
            ]);
    }

    /** Header action on Religious content and on this list. */
    public static function importAction(): Action
    {
        $importer = app(HadithImporter::class);

        return Action::make('import_hadith')
            ->label(__('content_imports.action'))
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->modalDescription(__('content_imports.help'))
            ->modalSubmitActionLabel(__('content_imports.start'))
            ->schema([
                Select::make('content_source_id')->label(__('content_imports.source'))
                    ->options(fn (): array => $importer->sourceOptions())
                    ->helperText(fn (): string => $importer->sourceOptions() === [] ? __('content_imports.no_sources') : __('content_imports.source_help'))
                    ->required(),
                FileUpload::make('file')->label(__('content_imports.file'))
                    ->helperText(__('content_imports.file_help', ['max' => HadithImporter::MAX_ROWS]))
                    ->disk('local')
                    ->directory('content-imports')
                    ->visibility('private')
                    ->preserveFilenames(false)
                    ->storeFileNamesIn('file_name')
                    ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel', 'application/json'])
                    ->maxSize(20480)
                    ->required(),
                Select::make('area')->label(__('content_imports.area'))
                    ->options(collect(HadithImporter::AREAS)->mapWithKeys(fn (ContentArea $area): array => [$area->value => $area->getLabel()])->all())
                    ->default(ContentArea::Hadith->value)->required()
                    ->helperText(__('content_imports.area_help')),
                Select::make('app')->label(__('content_imports.app'))->options(['quran' => __('Lisan Quran'), 'pro' => __('Lisan Pro')])->placeholder(__('Both apps')),
                Toggle::make('submit_for_review')->label(__('content_imports.submit_for_review'))->default(true),
            ])
            ->action(function (array $data, LivewireComponent $livewire) use ($importer): void {
                try {
                    $import = $importer->start(auth()->user(), (int) $data['content_source_id'], (string) $data['file'], (string) ($data['file_name'] ?? basename((string) $data['file'])), $data['app'] ?? null, (bool) ($data['submit_for_review'] ?? true), (string) ($data['area'] ?? ContentArea::Hadith->value));
                    BackgroundWork::started($livewire, __('content_imports.queued'), [BackgroundWork::importKey($import)]);
                } catch (ValidationException $e) {
                    Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();
                }
            });
    }

    /** Header action on this list: bring hadith straight from the HadeethEnc API, one category at a time. */
    public static function fetchAction(): Action
    {
        $importer = app(HadithImporter::class);

        return Action::make('fetch_hadeethenc')
            ->label(__('content_imports.fetch_action'))
            ->icon(Heroicon::OutlinedCloudArrowDown)
            ->color('warning')
            ->modalDescription(__('content_imports.fetch_help'))
            ->modalSubmitActionLabel(__('content_imports.fetch_start'))
            ->schema([
                Select::make('content_source_id')->label(__('content_imports.fetch_source'))
                    ->options(fn (): array => $importer->sourceOptions())
                    ->helperText(fn (): string => $importer->sourceOptions() === [] ? __('content_imports.no_sources') : __('content_imports.fetch_source_help'))
                    ->required(),
                Select::make('category_id')->label(__('content_imports.category'))
                    ->options(function (): array {
                        try {
                            return app(HadeethEncClient::class)->categories();
                        } catch (RuntimeException) {
                            return [];
                        }
                    })
                    ->searchable()
                    ->helperText(__('content_imports.category_help'))
                    ->required(),
                TextInput::make('limit')->label(__('content_imports.limit'))->numeric()->integer()->minValue(1)->maxValue(HadithImporter::MAX_FETCH)->default(20)->required()
                    ->helperText(__('content_imports.limit_help', ['max' => HadithImporter::MAX_FETCH])),
                Select::make('area')->label(__('content_imports.area'))
                    ->options(collect(HadithImporter::AREAS)->mapWithKeys(fn (ContentArea $area): array => [$area->value => $area->getLabel()])->all())
                    ->default(ContentArea::Hadith->value)->required()
                    ->helperText(__('content_imports.area_help')),
                Select::make('app')->label(__('content_imports.app'))->options(['quran' => __('Lisan Quran'), 'pro' => __('Lisan Pro')])->placeholder(__('Both apps')),
                Toggle::make('submit_for_review')->label(__('content_imports.submit_for_review'))->default(true),
            ])
            ->action(function (array $data, LivewireComponent $livewire) use ($importer): void {
                try {
                    $import = $importer->startFetch(auth()->user(), (int) $data['content_source_id'], (int) $data['category_id'], (int) $data['limit'], $data['app'] ?? null, (bool) ($data['submit_for_review'] ?? true), (string) ($data['area'] ?? ContentArea::Hadith->value));
                    BackgroundWork::started($livewire, __('content_imports.fetch_queued'), [BackgroundWork::importKey($import)]);
                } catch (ValidationException $e) {
                    Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();
                }
            });
    }

    /** Header action on this list: a whole Quran translation from QuranEnc.com, into the Quran reader. */
    public static function quranEncAction(): Action
    {
        $fetcher = app(QuranTranslationFetcher::class);

        return Action::make('fetch_quranenc')
            ->label(__('content_imports.quranenc_action'))
            ->icon(Heroicon::OutlinedBookOpen)
            ->color('success')
            ->modalDescription(__('content_imports.quranenc_help'))
            ->modalSubmitActionLabel(__('content_imports.quranenc_start'))
            ->schema([
                Select::make('content_source_id')->label(__('content_imports.quranenc_source'))
                    ->options(fn (): array => $fetcher->sourceOptions())
                    ->helperText(fn (): string => $fetcher->sourceOptions() === [] ? __('content_imports.quranenc_no_sources') : __('content_imports.quranenc_source_help'))
                    ->required(),
                Select::make('key')->label(__('content_imports.quranenc_translation'))
                    ->options(function () use ($fetcher): array {
                        try {
                            return $fetcher->translationOptions();
                        } catch (RuntimeException) {
                            return [];
                        }
                    })
                    ->searchable()
                    ->helperText(__('content_imports.quranenc_translation_help'))
                    ->required(),
            ])
            ->action(function (array $data, LivewireComponent $livewire) use ($fetcher): void {
                try {
                    $import = $fetcher->start(auth()->user(), (int) $data['content_source_id'], (string) $data['key']);
                    BackgroundWork::started($livewire, __('content_imports.quranenc_queued'), [BackgroundWork::importKey($import)]);
                } catch (ValidationException $e) {
                    Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();
                }
            });
    }

    public static function getPages(): array
    {
        return ['index' => ListContentImports::route('/')];
    }
}
