<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Services\GamificationService;
use App\Services\QuizService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    public function show(Request $request, Enrollment $enrollment, Lesson $lesson, GamificationService $gamification): View
    {
        $quiz = $this->quizFor($request, $enrollment, $lesson);
        $quiz->load('questions');

        return view('learn.quiz', [
            'enrollment' => $enrollment->load('course.track'),
            'course' => $enrollment->course,
            'lesson' => $lesson,
            'quiz' => $quiz,
            'result' => session('quiz_result'),
            'progress' => $gamification->summary($request->user()),
            'alreadyPassed' => $quiz->attempts()->where('user_id', $request->user()->id)->where('passed', true)->exists(),
        ]);
    }

    public function attempt(Request $request, Enrollment $enrollment, Lesson $lesson, QuizService $quizzes): RedirectResponse
    {
        $quiz = $this->quizFor($request, $enrollment, $lesson);

        $request->validate([
            'answers' => ['nullable', 'array'],
            'answers.*' => ['nullable', 'integer', 'min:0', 'max:9'],
        ]);

        $result = $quizzes->attempt($request->user(), $quiz, $request->input('answers', []));

        return redirect()->route('learn.quiz', [$enrollment, $lesson])->with('quiz_result', $result);
    }

    /** A published quiz for a lesson of the learner's own active enrollment; anything else is a 404. */
    private function quizFor(Request $request, Enrollment $enrollment, Lesson $lesson): Quiz
    {
        abort_unless($enrollment->user_id === $request->user()->id && $enrollment->isActive(), 404);
        abort_unless($lesson->module->course_id === $enrollment->course_id, 404);

        $quiz = $lesson->quiz;
        abort_unless($quiz?->is_published, 404);

        return $quiz;
    }
}
