<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Services\LessonGate;
use App\Services\LessonPlayer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** F-105 lesson player for both apps: chapters, captions, transcript, playlist and resume. */
class LessonPlayerController extends Controller
{
    public function show(Request $request, Enrollment $enrollment, Lesson $lesson, LessonPlayer $player): JsonResponse
    {
        $this->authorizeLesson($request, $enrollment, $lesson);

        return response()->json(['data' => $player->forLesson($enrollment, $lesson)]);
    }

    public function savePosition(Request $request, Enrollment $enrollment, Lesson $lesson, LessonPlayer $player, LessonGate $gate): JsonResponse
    {
        $this->authorizeLesson($request, $enrollment, $lesson);
        $validated = $request->validate(['position_seconds' => ['required', 'integer', 'min:0', 'max:86400']]);

        $state = $gate->states($enrollment)->get($lesson->id);
        abort_if($state['locked'] ?? false, 422, __('Finish the quiz in an earlier lesson first.'));

        $player->savePosition($enrollment, $lesson, (int) $validated['position_seconds']);

        return response()->json(['data' => ['position_seconds' => (int) $validated['position_seconds']]]);
    }

    private function authorizeLesson(Request $request, Enrollment $enrollment, Lesson $lesson): void
    {
        abort_unless($enrollment->user_id === $request->user()->id && $enrollment->isActive(), 404);
        abort_unless($lesson->module->course_id === $enrollment->course_id, 404);
        $enrollment->loadMissing('course.modules.lessons');
    }
}
