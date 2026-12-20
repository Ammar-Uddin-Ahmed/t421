<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\PhraseResource;
use App\Models\Dialect;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonPhrase;
use App\Models\LiveSession;
use App\Services\ChatService;
use App\Services\ClassCompetitionService;
use App\Services\GamificationService;
use App\Services\LessonCompletion;
use App\Services\LessonGate;
use App\Services\LessonPlayer;
use App\Services\LiveSessionService;
use App\Services\PhraseService;
use App\Services\WordMatchGame;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LearnController extends Controller
{
    public function show(Request $request, Enrollment $enrollment, LessonGate $gate): View
    {
        $this->authorizeEnrollment($request, $enrollment);

        $enrollment->load(['certificate', 'course.track', 'course.modules.lessons', 'course.materials', 'cohort.tutor.tutorProfile', 'cohort.liveSessions', 'cohort.conversation']);

        return view('learn.show', [
            'enrollment' => $enrollment,
            'course' => $enrollment->course,
            'completedIds' => $enrollment->completedLessons()->pluck('lessons.id')->all(),
            'lockedIds' => $gate->states($enrollment)->filter(fn (array $state): bool => $state['locked'])->keys()->all(),
            'assignments' => $enrollment->cohort->assignments()->published()
                ->with(['submissions' => fn ($q) => $q->where('user_id', $request->user()->id)])->get(),
            'competitions' => app(ClassCompetitionService::class)->forLearner($request->user(), $enrollment->cohort_id),
        ]);
    }

    public function lesson(Request $request, Enrollment $enrollment, Lesson $lesson, PhraseService $phrases, LessonGate $gate): View|RedirectResponse
    {
        $this->authorizeEnrollment($request, $enrollment);
        abort_unless($lesson->module->course_id === $enrollment->course_id, 404);

        $state = $gate->states($enrollment)->get($lesson->id);
        if ($state['locked']) {
            return redirect()->route('learn.lesson', [$enrollment, $state['blocked_by']])
                ->with('error', __('Take the quiz in this lesson and submit your answers before you go on.'));
        }

        $enrollment->load('course.track', 'course.modules.lessons');
        $lessons = $enrollment->course->modules->flatMap->lessons->values();
        $index = $lessons->search(fn ($l) => $l->id === $lesson->id);

        return view('learn.lesson', [
            'enrollment' => $enrollment,
            'course' => $enrollment->course,
            'lesson' => $lesson,
            'previous' => $index > 0 ? $lessons[$index - 1] : null,
            'next' => $lessons[$index + 1] ?? null,
            'isCompleted' => $enrollment->completedLessons()->whereKey($lesson->id)->exists(),
            'hasQuiz' => $lesson->quiz()->where('is_published', true)->exists(),
            'quizPending' => $state['quiz_pending'],
            'hasGame' => app(WordMatchGame::class)->isAvailable($lesson),
            'practice' => $this->phrasePractice($enrollment, $lesson, $request, $phrases),
            // F-105: chapters, captions, transcript, playlist and resume (the lesson is unlocked here).
            'player' => app(LessonPlayer::class)->forLesson($enrollment, $lesson),
        ]);
    }

    /**
     * Published phrases of the lesson for the listen-and-read section, every accent included so the
     * learner can switch accent on the page. Null when nothing is published.
     *
     * @return array<string, mixed>|null
     */
    private function phrasePractice(Enrollment $enrollment, Lesson $lesson, Request $request, PhraseService $phrases): ?array
    {
        $codes = $phrases->availableDialects($lesson);
        if ($codes === []) {
            return null;
        }

        $profileAccent = $request->user()->studentProfile?->dialect?->code;
        $default = in_array($profileAccent, $codes, true) ? $profileAccent
            : (in_array(PhraseService::FALLBACK_ACCENT, $codes, true) ? PhraseService::FALLBACK_ACCENT : $codes[0]);

        $items = [];
        foreach ($phrases->forLesson($lesson, $default, $request->user()) as $variant) {
            $data = (new PhraseResource($variant))->resolve($request);
            $items[$data['id']] = [
                'id' => $data['id'], 'meaning' => $data['meaning'], 'tip' => $data['tip'], 'fallback' => $data['accent_used'],
                'variants' => [$data['accent_used'] => $this->variantPayload($data)],
            ];
        }
        foreach ($codes as $code) {
            foreach ($phrases->forLesson($lesson, $code, $request->user()) as $variant) {
                $data = (new PhraseResource($variant))->resolve($request);
                if ($data['accent_used'] === $code) {
                    $items[$data['id']]['variants'][$code] = $this->variantPayload($data);
                }
            }
        }

        return [
            'accents' => Dialect::whereIn('code', $codes)->orderBy('sort')->orderBy('id')->get()
                ->map(fn (Dialect $d): array => ['code' => $d->code, 'label' => $d->tr('name')])->all(),
            'default' => $default,
            'completeUrl' => route('learn.phrase.complete', [$enrollment, $lesson, 'PHRASE']),
            'phrases' => array_values($items),
        ];
    }

    /**
     * @param  array<string, mixed>  $data  PhraseResource output
     * @return array<string, mixed>
     */
    private function variantPayload(array $data): array
    {
        return [
            'text_ar' => $data['text_ar'], 'transliteration' => $data['transliteration'], 'audio_url' => $data['audio_url'],
            'reviewer' => $data['reviewer'], 'words' => $data['words'],
        ];
    }

    public function complete(Request $request, Enrollment $enrollment, Lesson $lesson, GamificationService $gamification, LessonGate $gate): RedirectResponse
    {
        $this->authorizeEnrollment($request, $enrollment);
        abort_unless($lesson->module->course_id === $enrollment->course_id, 404);

        if ($block = $gate->completionBlock($enrollment, $lesson)) {
            return redirect()->route('learn.lesson', [$enrollment, $block === 'lesson_locked' ? $gate->states($enrollment)[$lesson->id]['blocked_by'] : $lesson])
                ->with('error', $block === 'prerequisites_required' ? LessonCompletion::blockMessage($block) : __('Take the quiz in this lesson and submit your answers before you go on.'));
        }

        $enrollment->completedLessons()->syncWithoutDetaching([$lesson->id => ['completed_at' => now()]]);
        $enrollment->recalculateProgress();

        $gamification->recordActivity($request->user());
        $pointsAwarded = $gamification->awardForLesson($request->user(), $lesson);

        $next = $request->input('next');
        $message = $pointsAwarded > 0
            ? __('Lesson completed. Great work!').' '.__('+:count points', ['count' => $pointsAwarded])
            : __('Lesson completed. Great work!');

        return $next
            ? redirect()->route('learn.lesson', [$enrollment, $next])->with('status', $message)
            : redirect()->route('learn.show', $enrollment)->with('status', $message);
    }

    /** Records that the learner went through a phrase on the lesson page (listen mode). Idempotent per phrase per day. */
    public function completePhrase(Request $request, Enrollment $enrollment, Lesson $lesson, LessonPhrase $phrase, PhraseService $phrases, GamificationService $gamification): JsonResponse
    {
        $this->authorizeEnrollment($request, $enrollment);
        abort_unless($lesson->module->course_id === $enrollment->course_id && $phrase->lesson_id === $lesson->id, 404);
        abort_unless($phrase->variants()->published()->exists(), 404);

        $recorded = $phrases->complete($request->user(), $phrase, 'listen');

        return response()->json(['recorded' => $recorded, 'daily_goal' => $gamification->dailyGoal($request->user())]);
    }

    public function join(Request $request, LiveSession $liveSession, LiveSessionService $live): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->isMinor(), 403, __('Live classes are not available for child accounts.'));
        abort_unless($user->isAdmin() || $liveSession->tutor_id === $user->id || $user->isEnrolledIn($liveSession->cohort), 403);

        if (! $liveSession->isJoinable() && $liveSession->tutor_id !== $user->id) {
            return back()->with('error', __('This session is not open yet. You can join 10 minutes before it starts.'));
        }

        return redirect()->away($live->joinUrlFor($liveSession, $user));
    }

    public function messageTutor(Request $request, Enrollment $enrollment, ChatService $chat): RedirectResponse
    {
        $this->authorizeEnrollment($request, $enrollment);
        $tutor = $enrollment->cohort->tutor;
        abort_unless($tutor, 404);

        $conversation = $chat->directConversation($request->user(), $tutor, $enrollment->cohort);

        return redirect()->route('chat', $conversation);
    }

    private function authorizeEnrollment(Request $request, Enrollment $enrollment): void
    {
        abort_unless($enrollment->user_id === $request->user()->id && $enrollment->isActive(), 404);
    }
}
