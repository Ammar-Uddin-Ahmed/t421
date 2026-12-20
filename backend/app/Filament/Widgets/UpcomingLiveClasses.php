<?php

namespace App\Filament\Widgets;

use App\Enums\LiveSessionStatus;
use App\Filament\Resources\LiveSessions\LiveSessionResource;
use App\Filament\Support\StatusColor;
use App\Models\LiveSession;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Live and scheduled classes for the next 7 days across all cohorts.
 */
class UpcomingLiveClasses extends TableWidget
{
    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 2];

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Upcoming live classes'))
            ->description(__('Next 7 days'))
            ->query(fn () => LiveSession::query()
                ->with(['cohort.course', 'tutor'])
                ->where(fn ($query) => $query
                    ->where('status', LiveSessionStatus::Live)
                    ->orWhere(fn ($scheduled) => $scheduled
                        ->where('status', LiveSessionStatus::Scheduled)
                        ->whereBetween('starts_at', [now(), now()->addDays(7)])))
                ->orderBy('starts_at'))
            ->defaultPaginationPageOption(5)
            ->paginated([5, 10])
            ->emptyStateIcon('heroicon-o-calendar-days')
            ->emptyStateHeading(__('No sessions in the next 7 days'))
            ->columns([
                TextColumn::make('starts_at')
                    ->label(__('When'))
                    ->dateTime('D j M · H:i')
                    ->description(fn (LiveSession $record): string => $record->starts_at->diffForHumans()),
                TextColumn::make('title')
                    ->label(__('Session'))
                    ->weight('medium')
                    ->description(fn (LiveSession $record): string => implode(' · ', array_filter([$record->cohort?->course?->tr('title'), $record->cohort?->name])))
                    ->wrap(),
                TextColumn::make('tutor.name')->label(__('Tutor')),
                TextColumn::make('status')->label(__('Status'))->badge()->color(fn ($state): string => StatusColor::for($state)),
            ])
            ->recordActions([
                Action::make('open')
                    ->label(__('Edit'))
                    ->icon('heroicon-o-pencil-square')
                    ->url(fn (LiveSession $record): string => LiveSessionResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
