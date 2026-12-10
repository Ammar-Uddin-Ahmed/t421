<?php

namespace App\Filament\Resources\Lessons\Pages;

use App\Filament\Resources\Lessons\LessonResource;
use App\Models\Lesson;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLesson extends EditRecord
{
    protected static string $resource = LessonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // F-039 for lessons: the person who checked the lesson is named to learners. Editing the lesson clears it.
            Action::make('markReviewed')
                ->label(__('Mark as reviewed'))
                ->icon('heroicon-o-check-badge')
                ->requiresConfirmation()
                ->modalDescription(__('You will be shown to learners as the person who checked this lesson.'))
                ->visible(fn (Lesson $record): bool => $record->reviewed_at === null && $this->canReview())
                ->action(fn (Lesson $record) => $record->markReviewedBy(auth()->user())),
            Action::make('clearReview')
                ->label(__('Clear review'))
                ->color('gray')
                ->visible(fn (Lesson $record): bool => $record->reviewed_at !== null && $this->canReview())
                ->action(fn (Lesson $record) => $record->forceFill(['reviewed_by' => null, 'reviewed_at' => null])->save()),
            DeleteAction::make(),
        ];
    }

    private function canReview(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->canReviewContent();
    }
}
