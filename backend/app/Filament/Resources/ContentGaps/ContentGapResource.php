<?php

namespace App\Filament\Resources\ContentGaps;

use App\Filament\Resources\ContentGaps\Pages\ListContentGaps;
use App\Filament\Resources\ContentItems\ContentItemResource;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\ContentGap;
use App\Services\Ai\ContentDrafter;
use App\Services\ContentGaps;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component as LivewireComponent;
use UnitEnum;

/**
 * The gap report (F-060): what learners asked the AI tutor that no approved content answers, most asked first. From a
 * row the admin can start Draft with AI with the question as its topic, or dismiss it. No learner is shown.
 */
class ContentGapResource extends Resource
{
    protected static ?string $model = ContentGap::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Board;

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return __('content_gaps.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('content_gaps.plural');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $open = ContentGap::query()->where('status', ContentGap::STATUS_OPEN)->count();

        return $open > 0 ? (string) $open : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->description(__('content_gaps.help'))
            ->modifyQueryUsing(fn ($query) => $query->with('draftRequest.contentItem'))
            ->defaultSort(fn ($query) => $query->orderByDesc('times_asked')->orderByDesc('last_asked_at'))
            ->columns([
                TextColumn::make('question')->label(__('content_gaps.question'))->wrap()->searchable(),
                TextColumn::make('app')->label(__('content_gaps.app'))->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'quran' => __('Lisan Quran'), 'pro' => __('Lisan Pro'), default => __('content_gaps.both')
                    })
                    ->placeholder(__('content_gaps.both')),
                TextColumn::make('times_asked')->label(__('content_gaps.times_asked'))->numeric()->sortable(),
                TextColumn::make('last_asked_at')->label(__('content_gaps.last_asked'))->since()->sortable(),
                TextColumn::make('status')->label(__('content_gaps.status'))->badge()
                    ->formatStateUsing(fn (string $state): string => __("content_gaps.statuses.{$state}"))
                    ->color(fn (string $state): string => match ($state) {
                        ContentGap::STATUS_DRAFTED => 'success',
                        ContentGap::STATUS_DISMISSED => 'gray',
                        default => 'warning',
                    }),
                TextColumn::make('draftRequest.contentItem.title_en')->label(__('content_gaps.draft_request'))->wrap()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('content_gaps.status'))->options(__('content_gaps.statuses'))->default(ContentGap::STATUS_OPEN),
                SelectFilter::make('app')->label(__('content_gaps.app'))->options(['quran' => __('Lisan Quran'), 'pro' => __('Lisan Pro')]),
            ])
            ->recordActions([
                Action::make('draft')
                    ->label(__('content_gaps.draft'))
                    ->icon(Heroicon::OutlinedSparkles)
                    ->color('warning')
                    ->visible(fn (ContentGap $record): bool => $record->status !== ContentGap::STATUS_DRAFTED)
                    ->disabled(fn (): bool => ! app(ContentDrafter::class)->isAvailable())
                    ->modalHeading(fn (ContentGap $record): string => $record->question)
                    ->modalDescription(__('ai_drafts.action_help'))
                    ->modalSubmitActionLabel(__('ai_drafts.start'))
                    ->fillForm(fn (ContentGap $record): array => [
                        'kind' => 'explanation',
                        'topic' => mb_substr($record->question, 0, 200),
                        'audience' => 'all',
                        'app' => $record->app,
                        'languages' => ['en'],
                    ])
                    ->schema(ContentItemResource::draftSchema())
                    ->action(function (ContentGap $record, array $data, LivewireComponent $livewire): void {
                        $requests = ContentItemResource::startDraft($data, $livewire);
                        if ($requests !== null && $requests->isNotEmpty()) {
                            app(ContentGaps::class)->markDrafted($record, $requests->first(), auth()->user());
                        }
                    }),
                Action::make('dismiss')
                    ->label(__('content_gaps.dismiss'))
                    ->color('gray')
                    ->visible(fn (ContentGap $record): bool => $record->status === ContentGap::STATUS_OPEN)
                    ->requiresConfirmation()
                    ->modalDescription(__('content_gaps.dismiss_help'))
                    ->action(function (ContentGap $record): void {
                        app(ContentGaps::class)->dismiss($record, auth()->user());
                        Notification::make()->success()->title(__('content_gaps.dismissed'))->send();
                    }),
                Action::make('reopen')
                    ->label(__('content_gaps.reopen'))
                    ->color('gray')
                    ->visible(fn (ContentGap $record): bool => $record->status !== ContentGap::STATUS_OPEN)
                    ->action(fn (ContentGap $record) => app(ContentGaps::class)->reopen($record, auth()->user())),
            ])
            ->toolbarActions([
                BulkAction::make('dismiss_selected')
                    ->label(__('content_gaps.dismiss'))
                    ->requiresConfirmation()
                    ->modalDescription(__('content_gaps.dismiss_help'))
                    ->action(function (Collection $records): void {
                        $records->where('status', ContentGap::STATUS_OPEN)->each(fn (ContentGap $gap) => app(ContentGaps::class)->dismiss($gap, auth()->user()));
                        Notification::make()->success()->title(__('content_gaps.dismissed'))->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListContentGaps::route('/')];
    }
}
