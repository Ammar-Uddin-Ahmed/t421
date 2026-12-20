<?php

namespace App\Filament\Scholar\Widgets;

use App\Filament\Scholar\Resources\Questions\QuestionResource;
use App\Models\ScholarQuestion;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** The newest open questions from learners. The asker is never shown. */
class LatestQuestions extends TableWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Latest questions from learners'))
            ->description(__('Open questions, newest first. Learners are not named.'))
            ->query(fn () => ScholarQuestion::query()->where('status', 'open')->latest())
            ->defaultPaginationPageOption(5)
            ->paginated([5, 10])
            ->emptyStateIcon('heroicon-o-chat-bubble-left-right')
            ->emptyStateHeading(__('No open questions'))
            ->columns([
                TextColumn::make('question')->label(__('Question'))->limit(80)->wrap(),
                TextColumn::make('area')->label(__('Area'))->badge()->placeholder('—'),
                TextColumn::make('language')->label(__('Language'))->formatStateUsing(fn (string $state): string => strtoupper($state)),
                TextColumn::make('app')->label(__('App'))->placeholder('—'),
                TextColumn::make('created_at')->label(__('Asked'))->since(),
            ])
            ->recordActions([
                Action::make('answer')->label(__('Answer'))->icon('heroicon-o-chat-bubble-left-right')
                    ->url(QuestionResource::getUrl('index')),
            ]);
    }
}
