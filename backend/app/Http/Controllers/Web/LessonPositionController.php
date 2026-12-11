<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Services\LessonGate;
use App\Services\LessonPlayer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** F-105: the web lesson player saves where the learner stopped, so the video resumes there next time. */
class LessonPositionController extends Controller
{
    public function __invoke(Request $request, Enrollment $enrollment, Lesson $lesson, LessonPlayer $player, LessonGate $gate): Response
    {
        abort_unless($enrollment->user_id === $request->user()->id && $enrollment->isActive(), 404);
        abort_unless($lesson->module->course_id === $enrollment->course_id, 404);
        abort_if($gate->states($enrollment)->get($lesson->id)['locked'] ?? false, 422);

        $validated = $request->validate(['position_seconds' => ['required', 'integer', 'min:0', 'max:86400']]);
        $player->savePosition($enrollment, $lesson, (int) $validated['position_seconds']);

        return response()->noContent();
    }
}
