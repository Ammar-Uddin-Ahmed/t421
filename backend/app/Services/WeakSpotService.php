<?php

namespace App\Services;

use App\Enums\QuizKind;
use App\Models\Enrollment;
use App\Models\GameResult;
use App\Models\Lesson;
use App\Models\LessonPhrase;
use App\Models\PhraseVariant;
use App\Models\QuizAttempt;
use App\Models\ReviewItem;
use App\Models\User;
use App\Support\ArabicText;

/**
 * F-064 weak-spot detection. Ranks the lessons a learner finds hardest from three signals they already produce:
 * questions their latest quiz attempt got wrong, phrases they keep forgetting in review, and a low last word-match score.
 * Only lessons in courses the learner is enrolled in count. Exam questions are counted but never shown.
 */
class WeakSpotService
{
    public const MAX_LESSONS = 5;

    /** A phrase is weak after this many lapses in review. */
    public const PHRASE_LAPSES = 2;

    /** A word-match round below this percentage is weak. */
    public const GAME_PERCENT = 70;

    /**
     * @return list<array{lesson_id: int, lesson: string, course: string, enrollment_id: int, score: int,
     *     quiz: ?array{wrong: int, total: int, questions: list<string>}, phrases: list<array{text_ar: string, meaning: string, lapses: int}>,
     *     game: ?array{correct: int, total: int}}>
     */
    public function forUser(User $user): array
    {
        $enrollments = $user->activeEnrollments()->get(['id', 'course_id'])->keyBy('course_id');
        if ($enrollments->isEmpty()) {
            return [];
        }

        $spots = [];
        $this->quizSignals($user, $spots);
        $this->phraseSignals($user, $spots);
        $this->gameSignals($user, $spots);
        if ($spots === []) {
            return [];
        }

        $lessons = Lesson::query()->whereIn('id', array_keys($spots))->with('module.course')->get()->keyBy('id');
        $ar = app()->getLocale() === 'ar';
        $result = [];
        foreach ($spots as $lessonId => $spot) {
            $lesson = $lessons->get($lessonId);
            /** @var Enrollment|null $enrollment */
            $enrollment = $lesson ? $enrollments->get($lesson->module->course_id) : null;
            if (! $lesson || ! $enrollment) {
                continue;
            }

            $phrases = collect($spot['phrases'] ?? [])->sortByDesc('lapses')->values();
            $score = ($spot['quiz']['wrong'] ?? 0) * 2
                + $phrases->sum('lapses')
                + (isset($spot['game']) ? $spot['game']['total'] - $spot['game']['correct'] : 0);

            $result[] = [
                'lesson_id' => $lesson->id,
                'lesson' => $lesson->tr('title'),
                'course' => $lesson->module->course->tr('title'),
                'enrollment_id' => $enrollment->id,
                'score' => $score,
                'quiz' => $spot['quiz'] ?? null,
                'phrases' => $phrases->take(3)->map(fn (array $p): array => [
                    'text_ar' => (string) ArabicText::forReader($p['text_ar'], $user),
                    'meaning' => (string) (($ar ? $p['meaning_ar'] : null) ?: $p['meaning_en']),
                    'lapses' => $p['lapses'],
                ])->all(),
                'game' => $spot['game'] ?? null,
            ];
        }

        usort($result, fn (array $a, array $b): int => [$b['score'], $a['lesson_id']] <=> [$a['score'], $b['lesson_id']]);

        return array_slice($result, 0, self::MAX_LESSONS);
    }

    /** @param  array<int, array<string, mixed>>  $spots */
    private function quizSignals(User $user, array &$spots): void
    {
        $latest = QuizAttempt::query()->where('user_id', $user->id)
            ->whereIn('id', QuizAttempt::query()->where('user_id', $user->id)->selectRaw('MAX(id)')->groupBy('quiz_id'))
            ->with('quiz.questions')->get();

        foreach ($latest as $attempt) {
            $quiz = $attempt->quiz;
            $answers = (array) $attempt->answers;
            $asked = $quiz->questions->filter(fn ($q): bool => array_key_exists($q->id, $answers) || array_key_exists((string) $q->id, $answers));
            $wrong = $asked->filter(fn ($q): bool => $answers[$q->id] === null || (int) $answers[$q->id] !== $q->correct_index);
            if ($wrong->isEmpty()) {
                continue;
            }

            $spots[$quiz->lesson_id]['quiz'] = [
                'wrong' => $wrong->count(),
                'total' => $asked->count(),
                'questions' => $quiz->kind === QuizKind::Exam ? [] : $wrong->take(3)->map(fn ($q): string => $q->tr('prompt'))->values()->all(),
            ];
        }
    }

    /** @param  array<int, array<string, mixed>>  $spots */
    private function phraseSignals(User $user, array &$spots): void
    {
        $items = ReviewItem::query()->where('user_id', $user->id)->where('item_type', ReviewItem::TYPE_PHRASE)
            ->where('lapses', '>=', self::PHRASE_LAPSES)->get(['item_id', 'lapses']);
        if ($items->isEmpty()) {
            return;
        }

        $phrases = LessonPhrase::query()->whereIn('id', $items->pluck('item_id'))->get()->keyBy('id');
        $variants = PhraseVariant::query()->published()->whereIn('lesson_phrase_id', $items->pluck('item_id'))->get()->groupBy('lesson_phrase_id');

        foreach ($items as $item) {
            $phrase = $phrases->get($item->item_id);
            $variant = $variants->get($item->item_id)?->first();
            if (! $phrase || ! $variant) {
                continue;
            }

            $spots[$phrase->lesson_id]['phrases'][] = [
                'text_ar' => $variant->text_ar,
                'meaning_en' => $phrase->meaning_en,
                'meaning_ar' => $phrase->meaning_ar,
                'lapses' => (int) $item->lapses,
            ];
        }
    }

    /** @param  array<int, array<string, mixed>>  $spots */
    private function gameSignals(User $user, array &$spots): void
    {
        $latest = GameResult::query()->where('user_id', $user->id)
            ->whereIn('id', GameResult::query()->where('user_id', $user->id)->selectRaw('MAX(id)')->groupBy('lesson_id'))
            ->get();

        foreach ($latest as $result) {
            if ($result->total > 0 && $result->correct * 100 < self::GAME_PERCENT * $result->total) {
                $spots[$result->lesson_id]['game'] = ['correct' => (int) $result->correct, 'total' => (int) $result->total];
            }
        }
    }
}
