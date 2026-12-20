<?php

namespace App\Filament\Resources\ContentItems;

use App\Enums\ContentArea;
use App\Enums\ContentStatus;
use App\Enums\Madhhab;
use App\Filament\Resources\ContentItems\Pages\ListContentItems;
use App\Filament\Support\AdminNavigationGroup;
use App\Filament\Support\AiDraftEntries;
use App\Livewire\BackgroundWork;
use App\Models\ContentDraftRequest;
use App\Models\ContentItem;
use App\Models\ContentSource;
use App\Models\QuranAyah;
use App\Models\QuranSurah;
use App\Services\Ai\ContentDrafter;
use App\Services\Ai\StoryIllustrator;
use App\Services\ContentReviewService;
use App\Services\VerseOfTheDay;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component as LivewireComponent;
use UnitEnum;

/**
 * Religious content (all areas of brief 5.1). Written by qualified people or loaded from approved sources; "Draft with
 * AI" (F-063) may write a first draft from approved texts only, labelled as an AI draft, which cannot go to the scholars
 * until its automatic checks pass. Every edit is a new version; nothing is published without the scholar approvals and
 * the source, school and depiction rules in ContentReviewService.
 */
class ContentItemResource extends Resource
{
    protected static ?string $model = ContentItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Board;

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return __('Religious content item');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Religious content');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /** @return array<int, Component> */
    public static function formSchema(): array
    {
        return [
            Select::make('area')->label(__('Area'))->options(ContentArea::class)->required()->live(),
            Select::make('app')->label(__('App'))->options(['quran' => __('Lisan Quran'), 'pro' => __('Lisan Pro')])->placeholder(__('Both apps')),
            TextInput::make('title_en')->label(__('Title (English)'))->required()->maxLength(200),
            TextInput::make('title_ar')->label(__('Title (Arabic)'))->maxLength(200)->extraInputAttributes(['dir' => 'rtl']),
            Textarea::make('body.en')->label(__('Text (English)'))->rows(6)
                ->required(fn (Get $get): bool => ! static::isVerse($get))
                ->hidden(fn (Get $get): bool => static::isVerse($get)),
            Textarea::make('body.ar')->label(__('Text (Arabic)'))->rows(6)->extraInputAttributes(['dir' => 'rtl'])
                ->hidden(fn (Get $get): bool => static::isVerse($get)),
            Textarea::make('body.ur')->label(__('ai_drafts.text_ur'))->rows(6)->extraInputAttributes(['dir' => 'rtl'])
                ->hidden(fn (Get $get): bool => static::isVerse($get)),
            Select::make('content_source_id')->label(__('Approved source'))
                ->options(fn (): array => ContentSource::query()->get()->filter->isUsable()->pluck('name', 'id')->all())
                ->helperText(__('Only sources approved by a board resolution with a written licence are listed.')),
            ...static::versePickerFields(),
            TextInput::make('source_locator')->label(__('Reference in the source'))->maxLength(200)
                ->readOnly(fn (Get $get): bool => static::isVerse($get))
                ->helperText(fn (Get $get): ?string => static::isVerse($get)
                    ? __('Filled in from the surah and verse chosen above. The text is taken from the imported Quran, never typed here.')
                    : null),
            TextInput::make('hadith_grade')->label(__('Hadith grade'))->maxLength(255),
            TextInput::make('grading_authority')->label(__('Grading authority'))->maxLength(500),
            CheckboxList::make('schools')->label(__('Schools shown'))->options(Madhhab::class)->columns(5),
            Select::make('audience')->label(__('Audience'))->options(['all' => __('Everyone'), 'kids' => __('Children'), 'teens' => __('Teenagers'), 'adults' => __('Adults')])->default('all')->required(),
            Select::make('depicts')->label(__('Does it depict a person?'))->options(['none' => __('No'), 'prophet' => __('A prophet'), 'companion' => __('A companion'), 'other_person' => __('Another person')])->default('none')->required(),
            Toggle::make('is_demo')->label(__('DEMO content (never shown in production)')),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('area')->label(__('Area'))->badge(),
                TextColumn::make('title_en')->label(__('Title'))->searchable()->wrap(),
                TextColumn::make('version')->label(__('Version')),
                // F-063: AI drafts are labelled, with the result of their automatic checks.
                TextColumn::make('written_by')->label(__('ai_drafts.written_by'))->badge()
                    ->state(fn (ContentItem $record): string => $record->isAiDraft() ? __('ai_drafts.ai_draft') : __('ai_drafts.person'))
                    ->color(fn (ContentItem $record): string => $record->isAiDraft() ? 'warning' : 'gray'),
                TextColumn::make('ai_checks_state')->label(__('ai_drafts.checks_title'))->badge()
                    ->state(fn (ContentItem $record): ?string => $record->isAiDraft() ? (($record->ai_checks['passed'] ?? false) ? __('ai_drafts.checks_passed') : __('ai_drafts.checks_failed')) : null)
                    ->color(fn (ContentItem $record): string => ($record->ai_checks['passed'] ?? false) ? 'success' : 'danger')
                    ->placeholder('—'),
                TextColumn::make('pictures_state')->label(__('ai_drafts.pictures.label'))->state(fn (ContentItem $record): ?string => StoryIllustrator::progress($record))->placeholder('—'),
                // F-104: the app that shows the item (empty = both apps).
                TextColumn::make('app')->label(__('Shown in'))->badge()
                    ->formatStateUsing(fn (?string $state): string => ['quran' => __('Lisan Quran'), 'pro' => __('Lisan Pro')][$state] ?? __('Both apps'))
                    ->placeholder(__('Both apps')),
                TextColumn::make('status')->label(__('Status'))->badge(),
                TextColumn::make('published_at')->label(__('Published'))->dateTime()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('Status'))->options(ContentStatus::class),
                SelectFilter::make('area')->label(__('Area'))->options(ContentArea::class),
                SelectFilter::make('app')->label(__('Shown in'))->options(['quran' => __('Lisan Quran'), 'pro' => __('Lisan Pro')]),
            ])
            ->recordActions([
                Action::make('ai_checks')
                    ->label(__('ai_drafts.checks_title'))
                    ->color('warning')
                    ->visible(fn (ContentItem $record): bool => $record->isAiDraft())
                    ->modalHeading(fn (ContentItem $record): string => $record->title_en)
                    ->modalSubmitActionLabel(__('ai_drafts.recheck'))
                    ->schema(fn (ContentItem $record): array => [
                        AiDraftEntries::drafted($record),
                        ...AiDraftEntries::checks($record),
                        ...AiDraftEntries::pictures($record),
                        ...AiDraftEntries::quiz($record),
                        ...AiDraftEntries::basedOn($record),
                    ])
                    ->action(function (ContentItem $record): void {
                        app(ContentDrafter::class)->recheck($record);
                        Notification::make()->success()->title(__('ai_drafts.rechecked'))->send();
                    }),
                Action::make('draw_pictures')
                    ->label(fn (ContentItem $record): string => filled($record->body['illustrations'] ?? null) ? __('ai_drafts.pictures.redraw') : __('ai_drafts.pictures.draw'))
                    ->color('warning')
                    ->visible(fn (ContentItem $record): bool => app(StoryIllustrator::class)->canDraw($record))
                    ->requiresConfirmation()
                    ->modalDescription(fn (ContentItem $record): string => __($record->status === ContentStatus::Published ? 'ai_drafts.pictures.confirm_published' : 'ai_drafts.pictures.confirm'))
                    ->action(function (ContentItem $record, LivewireComponent $livewire): void {
                        $key = BackgroundWork::picturesKey($record);
                        try {
                            app(StoryIllustrator::class)->start($record, auth()->user());
                            BackgroundWork::started($livewire, __('ai_drafts.pictures.started'), [$key]);
                        } catch (ValidationException $e) {
                            Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();
                        }
                    }),
                Action::make('edit')
                    ->label(__('Edit (new version)'))
                    ->fillForm(fn (ContentItem $record): array => $record->only(['area', 'app', 'title_en', 'title_ar', 'body', 'content_source_id', 'source_locator', 'hadith_grade', 'grading_authority', 'schools', 'audience', 'depicts', 'is_demo']))
                    ->schema([...static::formSchema(), TextInput::make('change_note')->label(__('What changed'))->required()->maxLength(500)])
                    ->action(function (ContentItem $record, array $data): void {
                        $note = $data['change_note'];
                        unset($data['change_note']);
                        static::run(fn () => app(ContentReviewService::class)->update($record, $data, auth()->user(), $note));
                    }),
                Action::make('submit')
                    ->label(__('Send for scholar review'))
                    ->visible(fn (ContentItem $record): bool => in_array($record->status, [ContentStatus::Draft, ContentStatus::ChangesRequested, ContentStatus::Withdrawn], true))
                    ->action(fn (ContentItem $record) => static::run(fn () => app(ContentReviewService::class)->submit($record, auth()->user()))),
                Action::make('publish')
                    ->label(__('Publish'))
                    ->color('success')
                    ->visible(fn (ContentItem $record): bool => $record->status === ContentStatus::Approved)
                    ->requiresConfirmation()
                    ->action(fn (ContentItem $record) => static::run(fn () => app(ContentReviewService::class)->publish($record, auth()->user()))),
                Action::make('withdraw')
                    ->label(__('Withdraw'))
                    ->color('danger')
                    ->visible(fn (ContentItem $record): bool => $record->status === ContentStatus::Published)
                    ->schema([Textarea::make('reason')->label(__('Reason'))->required()])
                    ->action(fn (ContentItem $record, array $data) => static::run(fn () => app(ContentReviewService::class)->withdraw($record, auth()->user(), $data['reason']))),
            ]);
    }

    /**
     * Verse of the day picker: a surah searched by number or name, then a verse shown with its opening words from the
     * imported Quran text. Together they write source_locator as surah:ayah, so nobody has to know the numbers.
     *
     * @return array<int, Component>
     */
    private static function versePickerFields(): array
    {
        return [
            Select::make('verse_surah')->label(__('Surah'))
                ->options(fn (): array => QuranSurah::query()->orderBy('surah')->get(['surah', 'name_transliteration', 'name_en', 'name_ar'])
                    ->mapWithKeys(fn (QuranSurah $surah): array => [$surah->surah => "{$surah->surah}. {$surah->name_transliteration} ({$surah->name_en}) · {$surah->name_ar}"])
                    ->all())
                ->searchable()
                ->optionsLimit(114)
                ->live()
                ->dehydrated(false)
                ->visible(fn (Get $get): bool => static::isVerse($get))
                ->required(fn (Get $get): bool => static::isVerse($get))
                ->afterStateHydrated(function (Select $component, Get $get): void {
                    [$surah] = static::parseVerseLocator($get('source_locator'));
                    $component->state($surah);
                })
                ->afterStateUpdated(function (Set $set): void {
                    $set('verse_ayah', null);
                    $set('source_locator', null);
                }),
            Select::make('verse_ayah')->label(__('Verse'))
                ->options(fn (Get $get): array => $get('verse_surah')
                    ? QuranAyah::query()->where('surah', (int) $get('verse_surah'))->orderBy('ayah')->get(['ayah', 'text'])
                        ->mapWithKeys(fn (QuranAyah $ayah): array => [$ayah->ayah => "{$ayah->ayah}. ".Str::limit($ayah->text, 70)])
                        ->all()
                    : [])
                ->searchable()
                ->optionsLimit(286)
                ->live()
                ->dehydrated(false)
                ->disabled(fn (Get $get): bool => blank($get('verse_surah')))
                ->visible(fn (Get $get): bool => static::isVerse($get))
                ->required(fn (Get $get): bool => static::isVerse($get))
                ->helperText(__('Pick the surah first, then the verse by its opening words.'))
                ->afterStateHydrated(function (Select $component, Get $get): void {
                    [, $ayah] = static::parseVerseLocator($get('source_locator'));
                    $component->state($ayah);
                })
                ->afterStateUpdated(fn (Set $set, Get $get, ?string $state) => $set('source_locator', $state && $get('verse_surah') ? $get('verse_surah').':'.$state : null)),
            TextEntry::make('verse_preview_ar')->label(__('Verse (Arabic, from the imported Quran)'))
                ->state(fn (Get $get): ?string => static::chosenVerse($get) ? QuranAyah::query()->where('surah', static::chosenVerse($get)[0])->where('ayah', static::chosenVerse($get)[1])->value('text') : null)
                ->extraAttributes(['dir' => 'rtl', 'lang' => 'ar'])
                ->visible(fn (Get $get): bool => static::isVerse($get) && static::chosenVerse($get) !== null),
            ...collect(['en' => __('English translation'), 'ur' => __('Urdu translation')])->map(fn (string $label, string $language): TextEntry => TextEntry::make("verse_preview_{$language}")->label($label)
                ->state(function (Get $get) use ($language): string {
                    $translation = static::chosenVerse($get) ? app(VerseOfTheDay::class)->translations(...static::chosenVerse($get))[$language] ?? null : null;

                    return $translation
                        ? $translation['text'].' — '.$translation['name']
                        : __('No approved translation in this language is imported yet. It appears here and in the apps once one is imported.');
                })
                ->extraAttributes($language === 'ur' ? ['dir' => 'rtl', 'lang' => 'ur'] : ['lang' => 'en'])
                ->helperText(__('Taken from the imported translation, never typed here.'))
                ->visible(fn (Get $get): bool => static::isVerse($get) && static::chosenVerse($get) !== null))->values()->all(),
        ];
    }

    /** @return array{0: int, 1: int}|null the surah and verse picked in the form */
    private static function chosenVerse(Get $get): ?array
    {
        return filled($get('verse_surah')) && filled($get('verse_ayah')) ? [(int) $get('verse_surah'), (int) $get('verse_ayah')] : null;
    }

    /** @return array{0: int|null, 1: int|null} surah and ayah of a "surah:ayah" reference */
    private static function parseVerseLocator(mixed $locator): array
    {
        if (! is_string($locator) || ! preg_match('/^\s*(\d{1,3})\s*:\s*(\d{1,3})\s*$/', $locator, $match)) {
            return [null, null];
        }

        return [(int) $match[1], (int) $match[2]];
    }

    /** The form is for a verse of the day: a surah:ayah reference only, no text. */
    private static function isVerse(Get $get): bool
    {
        $area = $get('area');

        return ($area instanceof ContentArea ? $area : ContentArea::tryFrom((string) $area)) === ContentArea::VerseOfTheDay;
    }

    /** F-063: the AI writes first drafts from published items only; they arrive here as drafts for scholar review. */
    public static function draftWithAiAction(): Action
    {
        $drafter = app(ContentDrafter::class);

        return Action::make('draft_with_ai')
            ->label(__('ai_drafts.action'))
            ->icon(Heroicon::OutlinedSparkles)
            ->color('warning')
            ->modalDescription(__('ai_drafts.action_help'))
            ->modalSubmitActionLabel(__('ai_drafts.start'))
            ->disabled(fn (): bool => ! $drafter->isAvailable())
            ->tooltip(fn (): ?string => $drafter->isAvailable() ? null : __('ai_drafts.unavailable'))
            ->schema(static::draftSchema())
            ->action(fn (array $data, LivewireComponent $livewire) => static::startDraft($data, $livewire));
    }

    /**
     * The Draft with AI form, shared with the gap report (which fills in the topic from a learner's question).
     *
     * @return array<int, Component>
     */
    public static function draftSchema(): array
    {
        $drafter = app(ContentDrafter::class);

        return [
            Select::make('kind')->label(__('ai_drafts.kind'))->options(__('ai_drafts.kinds'))->default('explanation')->required(),
            Select::make('area')->label(__('ai_drafts.area'))
                ->options(collect(ContentDrafter::AREAS)->mapWithKeys(fn (ContentArea $area): array => [$area->value => $area->getLabel()])->all())
                ->required(),
            TextInput::make('topic')->label(__('ai_drafts.topic'))->helperText(__('ai_drafts.topic_help'))->required()->maxLength(200),
            Select::make('based_on')->label(__('ai_drafts.based_on'))->helperText(__('ai_drafts.based_on_help'))
                ->multiple()->searchable()->options(fn (): array => $drafter->sourceOptions())->required(),
            Toggle::make('one_per_text')->label(__('ai_drafts.one_per_text'))->helperText(__('ai_drafts.one_per_text_help')),
            Select::make('audience')->label(__('ai_drafts.audience'))->options(['all' => __('Everyone'), 'kids' => __('Children'), 'teens' => __('Teenagers'), 'adults' => __('Adults')])->default('all')->required(),
            Select::make('app')->label(__('ai_drafts.app'))->options(['quran' => __('Lisan Quran'), 'pro' => __('Lisan Pro')])->placeholder(__('Both apps')),
            CheckboxList::make('languages')->label(__('ai_drafts.languages'))
                ->options(['en' => 'English', 'ar' => 'العربية', 'ur' => 'اردو'])->default(['en'])->columns(3)->required(),
        ];
    }

    /**
     * Queue the drafts and tell the admin; null (with an error shown) when the request is refused.
     *
     * @param  array<string, mixed>  $data
     * @return Collection<int, ContentDraftRequest>|null
     */
    public static function startDraft(array $data, LivewireComponent $livewire): ?Collection
    {
        try {
            $requests = app(ContentDrafter::class)->request(auth()->user(), $data, (bool) ($data['one_per_text'] ?? false));
            BackgroundWork::started($livewire, __('ai_drafts.queued', ['count' => $requests->count()]), $requests->map(BackgroundWork::draftKey(...))->values()->all());

            return $requests;
        } catch (ValidationException $e) {
            Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();

            return null;
        }
    }

    public static function createAction(): Action
    {
        return Action::make('create')
            ->label(__('New content item'))
            ->schema(static::formSchema())
            ->action(fn (array $data) => static::run(fn () => app(ContentReviewService::class)->create($data, auth()->user())));
    }

    private static function run(callable $action): void
    {
        try {
            $action();
            Notification::make()->success()->title(__('Saved and recorded in the audit log.'))->send();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();
        }
    }

    public static function getPages(): array
    {
        return ['index' => ListContentItems::route('/')];
    }
}
