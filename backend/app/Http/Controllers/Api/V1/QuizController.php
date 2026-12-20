<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Services\ExamService;
use App\Services\QuizService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    /** The quiz without answers: correct options are only revealed after an attempt. */
    public function show(Request $request, Lesson $lesson, ExamService $exams): JsonResponse
    {
        $quiz = $this->quizFor($request, $lesson);
        $quiz->load('questions');
        $best = $quiz->attempts()->where('user_id', $request->user()->id)->max('score_percent');
        $session = $quiz->isExam() ? $exams->openSession($request->user(), $quiz) : null;

        return response()->json(['data' => [
            'id' => $quiz->id,
            'title' => $quiz->tr('title'),
            'kind' => $quiz->kind->value,
            'time_limit_minutes' => $quiz->time_limit_minutes,
            'attempts_left' => $quiz->isExam() ? $exams->attemptsLeft($request->user(), $quiz) : null,
            'exam_session' => $session ? ['started_at' => $session->started_at->toIso8601String(), 'expires_at' => $session->expires_at?->toIso8601String(), 'seconds_left' => $session->secondsLeft()] : null,
            'pass_percent' => $quiz->pass_percent,
            'points_reward' => $quiz->points_reward,
            'best_score_percent' => $best,
            'passed' => $quiz->attempts()->where('user_id', $request->user()->id)->where('passed', true)->exists(),
            'questions' => $quiz->questions->map(fn ($question) => [
                'id' => $question->id,
                'prompt' => $question->tr('prompt'),
                'options' => $question->localizedOptions(),
            ]),
        ]]);
    }

    public function attempt(Request $request, Lesson $lesson, QuizService $quizzes, ExamService $exams): JsonResponse
    {
        $quiz = $this->quizFor($request, $lesson);

        $request->validate([
            'answers' => [$quiz->isExam() ? 'present' : 'required', 'array'],
            'answers.*' => ['nullable', 'integer', 'min:0', 'max:9'],
        ]);

        if ($quiz->isExam()) {
            // Exams never reveal the correct answers, so a retake stays fair.
            return response()->json(collect($exams->submit($request->user(), $quiz, $request->input('answers', [])))
                ->only(['score_percent', 'passed', 'pass_percent', 'points_awarded', 'late', 'attempts_left', 'gamification'])->all());
        }

        return response()->json($quizzes->attempt($request->user(), $quiz, $request->input('answers', [])));
    }

    public function start(Request $request, Lesson $lesson, ExamService $exams): JsonResponse
    {
        $quiz = $this->quizFor($request, $lesson);
        abort_unless($quiz->isExam(), 404);
        $session = $exams->start($request->user(), $quiz);

        return response()->json(['data' => [
            'started_at' => $session->started_at->toIso8601String(),
            'expires_at' => $session->expires_at?->toIso8601String(),
            'seconds_left' => $session->secondsLeft(),
            'attempts_left' => $exams->attemptsLeft($request->user(), $quiz),
        ]], 201);
    }

    /** A published quiz for a lesson the learner is actively enrolled in; anything else is a 404. */
    private function quizFor(Request $request, Lesson $lesson): Quiz
    {
        $courseId = $lesson->module->course_id;
        abort_unless($request->user()->activeEnrollments()->where('course_id', $courseId)->exists(), 404);

        $quiz = $lesson->quiz;
        abort_unless($quiz?->is_published, 404);

        return $quiz;
    }
}
