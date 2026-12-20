<?php

namespace App\Filament\Scholar\Resources\ReviewQueue;

use App\Enums\ContentStatus;
use App\Enums\Madhhab;
use App\Filament\Scholar\Resources\ReviewQueue\Pages\ListReviewQueue;
use App\Filament\Scholar\ScholarScope;
use App\Filament\Support\AiDraftEntries;
use App\Models\ContentApproval;
use App\Models\ContentItem;
use App\Services\ContentReviewService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/** Content waiting for scholar review (F-063). Each decision applies to the current version only. */
class ReviewQueueResource extends Resource
{
    protected static ?string $model = ContentItem::class;

    protected static ?string $slug = 'review-queue';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('Item to review');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Review queue');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = ScholarScope::waitingForMe()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereIn('status', [ContentStatus::InReview, ContentStatus::Approved])->with(['source', 'approvals']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('submitted_at')
            ->columns([
                TextColumn::make('submitted_at')->label(__('Submitted'))->dateTime(),
                TextColumn::make('area')->label(__('Area'))->badge(),
                TextColumn::make('title_en')->label(__('Title'))->searchable()->wrap(),
                TextColumn::make('version')->label(__('Version')),
                // F-063: AI drafts are labelled so the scholar knows to compare them with the approved texts.
                TextColumn::make('written_by')->label(__('ai_drafts.written_by'))->badge()
                    ->state(fn (ContentItem $record): string => $record->isAiDraft() ? __('ai_drafts.ai_draft') : __('ai_drafts.person'))
                    ->color(fn (ContentItem $record): string => $record->isAiDraft() ? 'warning' : 'gray'),
                TextColumn::make('source.name')->label(__('Source'))->placeholder('—'),
                TextColumn::make('status')->label(__('Status'))->badge(),
                TextColumn::make('approvals_progress')
                    ->label(__('Approvals'))
                    ->state(fn (ContentItem $record): string => static::approvalCount($record).' / '.(int) config('lisan.board.min_approvals')),
            ])
            ->recordActions([
                Action::make('read')
                    ->label(__('Read'))
                    ->modalSubmitAction(false)
                    ->schema(fn (ContentItem $record): array => [
                        ...($record->isAiDraft() ? [
                            TextEntry::make('ai_notice')->hiddenLabel()->state(__('ai_drafts.scholar_notice'))->color('warning'),
                            AiDraftEntries::drafted($record),
                        ] : []),
                        TextEntry::make('t')->label(__('Title'))->state($record->title_en),
                        TextEntry::make('b')->label(__('Text (English)'))->state($record->body['en'] ?? '—'),
                        TextEntry::make('a')->label(__('Text (Arabic)'))->state($record->body['ar'] ?? '—'),
                        ...(filled($record->body['ur'] ?? null) ? [TextEntry::make('u')->label(__('ai_drafts.text_ur'))->state($record->body['ur'])->extraAttributes(['dir' => 'rtl'])] : []),
                        ...AiDraftEntries::pictures($record),
                        TextEntry::make('s')->label(__('Source'))->state(trim(($record->source?->name ?? '—').' '.($record->source_locator ?? ''))),
                        TextEntry::make('g')->label(__('Grade'))->state($record->hadith_grade ? "{$record->hadith_grade} ({$record->grading_authority})" : '—'),
                        TextEntry::make('m')->label(__('Schools shown'))->state(implode(', ', (array) $record->schools) ?: '—'),
                        ...($record->isAiDraft() ? [
                            ...AiDraftEntries::quiz($record),
                            ...AiDraftEntries::checks($record),
                            ...AiDraftEntries::basedOn($record),
                        ] : []),
                    ]),
                Action::make('reviewed')
                    ->label(fn (ContentItem $record): string => match (static::myDecision($record)?->decision) {
                        'approve' => __('You approved'),
                        'changes' => __('You asked for changes'),
                        default => __('You rejected'),
                    })
                    ->color('gray')
                    ->disabled()
                    ->visible(fn (ContentItem $record): bool => static::myDecision($record) !== null),
                Action::make('approve')
                    ->label(__('Approve'))
                    ->color('success')
                    ->visible(fn (ContentItem $record): bool => static::myDecision($record) === null)
                    ->schema(fn (ContentItem $record): array => $record->area->showsSchools()
                        ? [Select::make('school')->label(__('I approve for the school'))->options(Madhhab::class)->required()]
                        : [])
                    ->action(fn (ContentItem $record, array $data) => static::decide($record, 'approve', null, $data['school'] ?? null)),
                Action::make('changes')
                    ->label(__('Ask for changes'))
                    ->color('warning')
                    ->visible(fn (ContentItem $record): bool => static::myDecision($record) === null)
                    ->schema([Textarea::make('note')->label(__('What needs to change'))->required()->maxLength(2000)])
                    ->action(fn (ContentItem $record, array $data) => static::decide($record, 'changes', $data['note'])),
                Action::make('reject')
                    ->label(__('Reject'))
                    ->color('danger')
                    ->visible(fn (ContentItem $record): bool => static::myDecision($record) === null)
                    ->schema([Textarea::make('note')->label(__('Reason'))->required()->maxLength(2000)])
                    ->action(fn (ContentItem $record, array $data) => static::decide($record, 'reject', $data['note'])),
            ]);
    }

    /** Distinct scholars who approved the current version. */
    public static function approvalCount(ContentItem $item): int
    {
        return $item->approvals
            ->where('version', $item->version)
            ->where('decision', 'approve')
            ->unique('scholar_profile_id')
            ->count();
    }

    /** The signed-in scholar's decision on the current version, if they have already reviewed it. */
    public static function myDecision(ContentItem $item): ?ContentApproval
    {
        $scholarId = auth()->user()?->scholarProfile?->id;

        return $scholarId === null ? null : $item->approvals
            ->where('version', $item->version)
            ->firstWhere('scholar_profile_id', $scholarId);
    }

    private static function decide(ContentItem $item, string $decision, ?string $note, mixed $school = null): void
    {
        try {
            app(ContentReviewService::class)->review($item, auth()->user(), $decision, $note, $school ? ($school instanceof Madhhab ? $school : Madhhab::from($school)) : null);
            Notification::make()->success()->title(__('Decision recorded.'))->send();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();
        }
    }

    public static function getPages(): array
    {
        return ['index' => ListReviewQueue::route('/')];
    }
}
