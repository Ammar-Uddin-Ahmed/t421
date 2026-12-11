<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Services\ExamService;
use App\Services\GamificationService;
use App\Services\QuizService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    public function show(Request $request, Enrollment $enrollment, Lesson $lesson, GamificationService $gamification, ExamService $exams): View
    {
        $quiz = $this->quizFor($request, $enrollment, $lesson);
        $quiz->load('questions');

        if ($quiz->isExam()) {
            return view('learn.exam', [
                'enrollment' => $enrollment->load('course.track'),
                'course' => $enrollment->course,
                'lesson' => $lesson,
                'quiz' => $quiz,
                'session' => $exams->openSession($request->user(), $quiz),
                'attemptsLeft' => $exams->attemptsLeft($request->user(), $quiz),
                'best' => $quiz->attempts()->where('user_id', $request->user()->id)->max('score_percent'),
                'passed' => $quiz->attempts()->where('user_id', $request->user()->id)->where('passed', true)->exists(),
                'result' => session('exam_result'),
            ]);
        }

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

    public function attempt(Request $request, Enrollment $enrollment, Lesson $lesson, QuizService $quizzes, ExamService $exams): RedirectResponse
    {
        $quiz = $this->quizFor($request, $enrollment, $lesson);

        $request->validate([
            'answers' => ['nullable', 'array'],
            'answers.*' => ['nullable', 'integer', 'min:0', 'max:9'],
        ]);

        if ($quiz->isExam()) {
            $result = $exams->submit($request->user(), $quiz, $request->input('answers', []));

            return redirect()->route('learn.quiz', [$enrollment, $lesson])
                ->with('exam_result', collect($result)->only(['score_percent', 'passed', 'pass_percent', 'late', 'attempts_left'])->all());
        }

        $result = $quizzes->attempt($request->user(), $quiz, $request->input('answers', []));

        return redirect()->route('learn.quiz', [$enrollment, $lesson])->with('quiz_result', $result);
    }

    public function start(Request $request, Enrollment $enrollment, Lesson $lesson, ExamService $exams): RedirectResponse
    {
        $quiz = $this->quizFor($request, $enrollment, $lesson);
        abort_unless($quiz->isExam(), 404);
        $exams->start($request->user(), $quiz);

        return redirect()->route('learn.quiz', [$enrollment, $lesson]);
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
