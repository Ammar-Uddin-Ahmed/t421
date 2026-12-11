<?php

namespace App\Filament\Tutor\Resources\Assignments\RelationManagers;

use App\Models\AssignmentSubmission;
use App\Services\AssignmentService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Read each answer and grade it with a score and feedback (F-070). Grading goes through AssignmentService. */
class SubmissionsRelationManager extends RelationManager
{
    protected static string $relationship = 'submissions';

    public static function getTitle($ownerRecord, string $pageClass): string
    {
        return __('Answers');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user', 'assignment'))
            ->defaultSort('submitted_at', 'desc')
            ->columns([
                TextColumn::make('user.name')->label(__('Learner'))->searchable(),
                TextColumn::make('submitted_at')->label(__('Handed in'))->dateTime()->sortable()
                    ->description(fn (AssignmentSubmission $record): ?string => app(AssignmentService::class)->isLate($record) ? __('Late') : null),
                TextColumn::make('body')->label(__('Answer'))->limit(80)->wrap(),
                TextColumn::make('score')->label(__('Score'))
                    ->formatStateUsing(fn (?int $state, AssignmentSubmission $record): string => $state === null ? '—' : $state.' / '.$record->assignment->max_score)
                    ->placeholder(__('Not graded')),
            ])
            ->recordActions([
                Action::make('grade')
                    ->label(fn (AssignmentSubmission $record): string => $record->isGraded() ? __('Change grade') : __('Grade'))
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->modalHeading(fn (AssignmentSubmission $record): string => __('Grade :name', ['name' => $record->user->name]))
                    ->modalDescription(fn (AssignmentSubmission $record): string => $record->body)
                    ->fillForm(fn (AssignmentSubmission $record): array => ['score' => $record->score, 'feedback' => $record->feedback])
                    ->schema(fn (AssignmentSubmission $record): array => [
                        TextInput::make('score')->label(__('Score'))->numeric()->minValue(0)->maxValue($record->assignment->max_score)->required()
                            ->suffix('/ '.$record->assignment->max_score),
                        Textarea::make('feedback')->label(__('Feedback'))->rows(4)->maxLength(5000),
                    ])
                    ->action(function (AssignmentSubmission $record, array $data): void {
                        app(AssignmentService::class)->grade(auth()->user(), $record, (int) $data['score'], $data['feedback'] ?? null);
                        Notification::make()->title(__('Grade saved'))->success()->send();
                    }),
            ]);
    }
}
