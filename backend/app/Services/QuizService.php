<?php

namespace App\Services;

use App\Models\Quiz;
use App\Models\User;

/** Grades a quiz attempt, records it and awards points. Shared by the API and the web portal. */
class QuizService
{
    public function __construct(private GamificationService $gamification) {}

    /**
     * @param  array<int|string, mixed>  $answers  question id => chosen option index
     * @return array{attempt_id: int, score_percent: int, passed: bool, pass_percent: int, points_awarded: int, results: array<int, array<string, mixed>>, gamification: array<string, int>}
     */
    public function attempt(User $user, Quiz $quiz, array $answers): array
    {
        $quiz->loadMissing('questions');

        $results = $quiz->questions->map(function ($question) use ($answers): array {
            $chosen = isset($answers[$question->id]) ? (int) $answers[$question->id] : null;

            return [
                'question_id' => $question->id,
                'chosen_index' => $chosen,
                'correct_index' => $question->correct_index,
                'is_correct' => $chosen === $question->correct_index,
                'explanation' => $question->tr('explanation'),
            ];
        });

        $total = max(1, $results->count());
        $score = (int) round($results->where('is_correct', true)->count() / $total * 100);
        $passed = $score >= $quiz->pass_percent;

        $attempt = $quiz->attempts()->create([
            'user_id' => $user->id,
            'score_percent' => $score,
            'passed' => $passed,
            'answers' => $results->mapWithKeys(fn (array $r): array => [$r['question_id'] => $r['chosen_index']])->all(),
        ]);

        $this->gamification->recordActivity($user);
        $pointsAwarded = $passed ? $this->gamification->awardForQuiz($user, $quiz) : 0;

        return [
            'attempt_id' => $attempt->id,
            'score_percent' => $score,
            'passed' => $passed,
            'pass_percent' => $quiz->pass_percent,
            'points_awarded' => $pointsAwarded,
            'results' => $results->values()->all(),
            'gamification' => $this->gamification->summary($user),
        ];
    }
}
