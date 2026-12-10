<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Services\LessonPlayer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The lesson player for the mobile apps (F-105): one payload, and saving where the learner stopped. */
class LessonPlayerController extends Controller
{
    public function show(Request $request, Enrollment $enrollment, Lesson $lesson, LessonPlayer $player): JsonResponse
    {
        $this->authorizeLesson($request, $enrollment, $lesson);

        return response()->json(['data' => $player->payload($lesson, $request->user())]);
    }

    public function position(Request $request, Enrollment $enrollment, Lesson $lesson, LessonPlayer $player): JsonResponse
    {
        $this->authorizeLesson($request, $enrollment, $lesson);
        $data = $request->validate([
            'seconds' => ['required', 'integer', 'min:0', 'max:86400'],
            'duration' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ]);

        return response()->json(['resume_at' => $player->savePosition($lesson, $request->user(), $data['seconds'], $data['duration'] ?? null)]);
    }

    private function authorizeLesson(Request $request, Enrollment $enrollment, Lesson $lesson): void
    {
        abort_unless($enrollment->user_id === $request->user()->id && $enrollment->isActive(), 404);
        abort_unless($lesson->module->course_id === $enrollment->course_id && LessonPlayer::isServable($lesson), 404);
    }
}
