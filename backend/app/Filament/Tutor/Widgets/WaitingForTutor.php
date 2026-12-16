<?php

namespace App\Filament\Tutor\Widgets;

use App\Filament\Tutor\Pages\Chat;
use App\Filament\Tutor\Resources\Assignments\AssignmentResource;
use App\Filament\Tutor\Resources\VoiceSubmissions\VoiceSubmissionResource;
use App\Filament\Tutor\TutorScope;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\VoiceSubmission;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;

/** What the tutor still has to answer: recordings, assignment answers and messages. Lines with nothing waiting are left out. */
class WaitingForTutor extends Widget
{
    protected static ?int $sort = 3;

    protected string $view = 'filament.tutor.widgets.waiting';

    /** @return list<array{icon: Heroicon, count: int, label: string, action: string, url: string}> */
    public function getItems(): array
    {
        $recordings = VoiceSubmissionResource::getEloquentQuery()->where('status', VoiceSubmission::STATUS_SUBMITTED)->count();
        $answers = AssignmentSubmission::query()->whereNull('graded_at')
            ->whereIn('assignment_id', TutorScope::assignments(Assignment::query())->select('id'))
            ->count();

        return array_values(array_filter([
            ['icon' => Heroicon::OutlinedMicrophone, 'count' => $recordings, 'label' => __('Recordings to listen to'), 'action' => __('Listen'), 'url' => VoiceSubmissionResource::getUrl('index')],
            ['icon' => Heroicon::OutlinedClipboardDocumentCheck, 'count' => $answers, 'label' => __('Assignment answers to mark'), 'action' => __('Mark'), 'url' => AssignmentResource::getUrl('index')],
            ['icon' => Heroicon::OutlinedChatBubbleLeftRight, 'count' => Chat::unreadTotal(), 'label' => __('Unread messages'), 'action' => __('Reply'), 'url' => Chat::getUrl()],
        ], fn (array $item): bool => $item['count'] > 0));
    }
}
