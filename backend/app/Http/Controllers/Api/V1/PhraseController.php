<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PhraseResource;
use App\Models\Dialect;
use App\Models\Lesson;
use App\Models\LessonPhrase;
use App\Services\Features;
use App\Services\GamificationService;
use App\Services\PhraseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PhraseController extends Controller
{
    public function index(Request $request, Lesson $lesson, PhraseService $phrases): JsonResponse
    {
        $request->validate(['dialect' => ['nullable', 'string', 'max:30']]);
        abort_unless($phrases->canAccess($request->user(), $lesson), 404);

        $chosen = $request->query('dialect') ?: $request->user()->studentProfile?->dialect?->code;

        return response()->json(['data' => [
            'lesson_id' => $lesson->id,
            'dialect' => $chosen,
            'available_dialects' => $phrases->availableDialects($lesson),
            'phrases' => PhraseResource::collection($phrases->forLesson($lesson, $chosen, $request->user()))->resolve(),
        ]]);
    }

    /** One phrase in one accent ("hear it in another accent"): only a published variant, else 404. */
    public function variant(Request $request, LessonPhrase $phrase, Dialect $dialect, PhraseService $phrases): PhraseResource
    {
        abort_unless($phrases->canAccess($request->user(), $phrase->lesson), 404);

        $variant = $phrase->variants()->published()->where('dialect_id', $dialect->id)
            ->with(['phrase', 'dialect', 'reviewer.tutorProfile', 'words'])->firstOrFail();

        return new PhraseResource($variant);
    }

    /** The learner listened to (read) a phrase today: idempotent per day, counts for the streak and the daily goal. */
    public function complete(Request $request, LessonPhrase $phrase, PhraseService $phrases, GamificationService $gamification): JsonResponse
    {
        $modes = app(Features::class)->enabled('voice_scoring') ? ['listen', 'speak'] : ['listen'];
        $data = $request->validate(['mode' => ['sometimes', Rule::in($modes)]]);

        $user = $request->user();
        abort_unless($phrases->canAccess($user, $phrase->lesson) && $phrase->variants()->published()->exists(), 404);

        $recorded = $phrases->complete($user, $phrase, $data['mode'] ?? 'listen');

        return response()->json([
            'recorded' => $recorded,
            'points_awarded' => $recorded ? $gamification->awardForPhrase($user, $phrase) : 0,
            'daily_goal' => $gamification->dailyGoal($user),
            'gamification' => $gamification->summary($user),
        ]);
    }
}
