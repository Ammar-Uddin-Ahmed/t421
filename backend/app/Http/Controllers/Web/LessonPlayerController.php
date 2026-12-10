<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonCaption;
use App\Services\LessonPlayer;
use App\Support\VideoEmbed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The lesson player on the websites (F-105): caption files for the video element, and saving the resume position. */
class LessonPlayerController extends Controller
{
    public function caption(Request $request, Enrollment $enrollment, Lesson $lesson, string $locale): Response
    {
        $this->authorizeLesson($request, $enrollment, $lesson);
        abort_unless(VideoEmbed::forViewer($lesson->video_url, $request->user()) !== null, 404);

        $caption = LessonCaption::query()->where('lesson_id', $lesson->id)->where('locale', $locale)->firstOrFail();

        return response($caption->vtt, 200, ['Content-Type' => 'text/vtt; charset=utf-8', 'Cache-Control' => 'private, max-age=300']);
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
