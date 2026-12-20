<?php

namespace App\Filament\Scholar\Widgets;

use App\Filament\Scholar\Resources\ReviewQueue\ReviewQueueResource;
use App\Filament\Scholar\ScholarScope;
use App\Models\ContentItem;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** Content in this scholar's areas that still needs their review, oldest first. */
class WaitingForReview extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Waiting for your review'))
            ->description(__('Content in your areas that you have not reviewed yet, oldest first.'))
            ->query(fn (): Builder => ScholarScope::waitingForMe()
                ->withCount(['approvals as approvals_count' => fn (Builder $q) => $q->where('decision', 'approve')->whereColumn('content_approvals.version', 'content_items.version')])
                ->orderBy('submitted_at'))
            ->defaultPaginationPageOption(5)
            ->paginated([5, 10])
            ->emptyStateIcon('heroicon-o-check-circle')
            ->emptyStateHeading(__('Nothing is waiting for you'))
            ->columns([
                TextColumn::make('title_en')->label(__('Title'))->weight('medium')->limit(50)
                    ->description(fn (ContentItem $r): ?string => $r->is_demo ? __('DEMO') : null),
                TextColumn::make('area')->label(__('Area'))->badge(),
                TextColumn::make('version')->label(__('Version')),
                TextColumn::make('approvals_count')->label(__('Approvals'))
                    ->formatStateUsing(fn ($state): string => $state.' / '.config('lisan.board.min_approvals')),
                TextColumn::make('submitted_at')->label(__('Sent for review'))->since()->placeholder('—'),
            ])
            ->recordActions([
                Action::make('review')->label(__('Review'))->icon('heroicon-o-clipboard-document-check')
                    ->url(ReviewQueueResource::getUrl('index')),
            ]);
    }
}
