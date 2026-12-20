<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\PhraseResource;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Services\PhraseService;
use App\Services\WeakSpotService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** F-064 focus areas (weak spots) and F-041 audio-first listening on the websites. */
class StudyController extends Controller
{
    public function focus(Request $request, WeakSpotService $weakSpots): View
    {
        return view('focus', ['spots' => $weakSpots->forUser($request->user())]);
    }

    public function listen(Request $request, Enrollment $enrollment, Lesson $lesson, PhraseService $phrases): View
    {
        abort_unless($enrollment->user_id === $request->user()->id && $enrollment->isActive(), 404);
        abort_unless($lesson->module->course_id === $enrollment->course_id, 404);

        $playlist = $phrases->forLesson($lesson, $request->user()->studentProfile?->dialect?->code, $request->user())
            ->map(fn ($variant): array => (new PhraseResource($variant))->resolve($request))
            ->map(fn (array $p): array => [
                'id' => $p['id'], 'text_ar' => $p['text_ar'], 'transliteration' => $p['transliteration'],
                'meaning' => $p['meaning'], 'audio_url' => $p['audio_url'],
            ])->values()->all();

        return view('learn.listen', ['enrollment' => $enrollment, 'lesson' => $lesson, 'playlist' => $playlist]);
    }
}
