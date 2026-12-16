<?php

namespace App\Filament\Tutor\Widgets;

use App\Enums\LiveSessionStatus;
use App\Filament\Support\LiveSessionActions;
use App\Filament\Support\StatusColor;
use App\Filament\Tutor\TutorScope;
use App\Models\LiveSession;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class UpcomingSessions extends TableWidget
{
    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Today & upcoming sessions (next 7 days)'))
            ->query(fn () => TutorScope::liveSessions(LiveSession::query())
                ->with('cohort.course')
                ->whereNotIn('status', [LiveSessionStatus::Cancelled, LiveSessionStatus::Ended])
                ->where(fn ($query) => $query
                    ->where('status', LiveSessionStatus::Live)
                    ->orWhereBetween('starts_at', [now()->subHours(2), now()->addDays(7)]))
                ->orderBy('starts_at'))
            ->paginated(false)
            ->emptyStateIcon('heroicon-o-calendar-days')
            ->emptyStateHeading(__('No sessions in the next 7 days'))
            ->columns([
                TextColumn::make('starts_at')
                    ->label(__('When'))
                    ->dateTime('D, M j · H:i', TutorScope::user()->timezone ?: null)
                    ->description(fn (LiveSession $record): string => $record->starts_at->diffForHumans()),
                TextColumn::make('title')
                    ->label(__('Session'))
                    ->description(fn (LiveSession $record): string => ($record->cohort?->course?->tr('title') ?? '').' · '.($record->cohort?->name ?? '')),
                TextColumn::make('duration_minutes')
                    ->label(__('Minutes')),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn ($state): string => StatusColor::for($state)),
            ])
            ->recordActions([
                LiveSessionActions::start(),
                LiveSessionActions::join(),
                LiveSessionActions::end(),
                LiveSessionActions::reopen(),
            ]);
    }
}
