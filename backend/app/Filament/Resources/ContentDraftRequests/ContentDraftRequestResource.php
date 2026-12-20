<?php

namespace App\Filament\Resources\ContentDraftRequests;

use App\Filament\Resources\ContentDraftRequests\Pages\ListContentDraftRequests;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\ContentDraftRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * "Draft with AI" requests (F-063), read only: whether each draft is still being written, was drafted (with a link to
 * the draft in Religious content) or failed, and why. The admin starts them from Religious content > Draft with AI.
 */
class ContentDraftRequestResource extends Resource
{
    protected static ?string $model = ContentDraftRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Board;

    protected static ?int $navigationSort = 5;

    public static function getModelLabel(): string
    {
        return __('ai_drafts.requests.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ai_drafts.requests.plural');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $queued = ContentDraftRequest::query()->where('status', ContentDraftRequest::STATUS_QUEUED)->count();

        return $queued > 0 ? (string) $queued : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll('5s')
            ->columns([
                TextColumn::make('created_at')->label(__('ai_drafts.requests.requested'))->dateTime(),
                TextColumn::make('requester.name')->label(__('ai_drafts.requests.requested_by'))->placeholder('—'),
                TextColumn::make('kind')->label(__('ai_drafts.kind'))->formatStateUsing(fn (string $state): string => __("ai_drafts.kinds.{$state}")),
                TextColumn::make('area')->label(__('ai_drafts.area'))->badge(),
                TextColumn::make('topic')->label(__('ai_drafts.topic'))->wrap()->searchable(),
                TextColumn::make('status')->label(__('ai_drafts.requests.status'))->badge()
                    ->formatStateUsing(fn (string $state): string => __("ai_drafts.requests.statuses.{$state}"))
                    ->color(fn (string $state): string => match ($state) {
                        ContentDraftRequest::STATUS_DONE => 'success',
                        ContentDraftRequest::STATUS_FAILED => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('contentItem.title_en')->label(__('ai_drafts.requests.draft'))->wrap()->placeholder('—'),
                TextColumn::make('error')->label(__('ai_drafts.requests.error'))->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('ai_drafts.requests.status'))->options(__('ai_drafts.requests.statuses')),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListContentDraftRequests::route('/')];
    }
}
