<?php

namespace App\Services;

use App\Models\GameResult;
use App\Models\Lesson;
use App\Models\PhraseVariant;
use App\Models\User;
use App\Support\ArabicText;
use Illuminate\Support\Collection;

/**
 * The word-match mini-game (F-086): match a lesson's reviewed Arabic phrases with their meanings. It uses published phrase
 * variants only (F-039), never Quran text (no game mechanics on the Quran), and earns no points: it is practice.
 */
class WordMatchGame
{
    public const MIN_PAIRS = 3;

    public const MAX_PAIRS = 6;

    public function __construct(private PhraseService $phrases) {}

    /** The lesson has enough reviewed phrases and is not part of the Quran track. */
    public function isAvailable(Lesson $lesson): bool
    {
        return $lesson->module->course->track?->code !== 'quran' && $this->pairs($lesson)->count() >= self::MIN_PAIRS;
    }

    public function canPlay(User $user, Lesson $lesson): bool
    {
        return $this->phrases->canAccess($user, $lesson) && $this->isAvailable($lesson);
    }

    /**
     * A new round: phrases in lesson order and their meanings shuffled.
     *
     * @return array{lesson_id: int, phrases: list<array{id: int, text_ar: string, transliteration: ?string}>, meanings: list<string>, best: ?array{correct: int, total: int}}
     */
    public function round(User $user, Lesson $lesson): array
    {
        $pairs = $this->pairs($lesson)->take(self::MAX_PAIRS);
        $best = GameResult::query()->where('user_id', $user->id)->where('lesson_id', $lesson->id)
            ->orderByDesc('correct')->orderBy('total')->first();

        return [
            'lesson_id' => $lesson->id,
            'phrases' => $pairs->map(fn (array $p): array => ['id' => $p['id'], 'text_ar' => $p['text_ar'], 'transliteration' => $p['transliteration']])->values()->all(),
            'meanings' => $pairs->pluck('meaning')->shuffle()->values()->all(),
            'best' => $best ? ['correct' => $best->correct, 'total' => $best->total] : null,
        ];
    }

    /**
     * Grades a round: `answers` maps a phrase id to the meaning the learner chose.
     *
     * @param  array<int|string, string|null>  $answers
     * @return array{correct: int, total: int, results: list<array{id: int, correct: bool, meaning: string}>}
     */
    public function grade(User $user, Lesson $lesson, array $answers): array
    {
        $pairs = $this->pairs($lesson)->take(self::MAX_PAIRS);
        $results = $pairs->map(fn (array $p): array => [
            'id' => $p['id'],
            'correct' => isset($answers[$p['id']]) && trim((string) $answers[$p['id']]) === $p['meaning'],
            'meaning' => $p['meaning'],
        ])->values();

        $correct = $results->where('correct', true)->count();
        GameResult::query()->create([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'correct' => $correct,
            'total' => $results->count(),
            'played_at' => now(),
        ]);

        return ['correct' => $correct, 'total' => $results->count(), 'results' => $results->all()];
    }

    /** @return Collection<int, array{id: int, text_ar: string, transliteration: ?string, meaning: string}> */
    private function pairs(Lesson $lesson): Collection
    {
        $ar = app()->getLocale() === 'ar';

        return $this->phrases->forLesson($lesson, null)
            ->map(fn (PhraseVariant $v): array => [
                'id' => $v->phrase->id,
                'text_ar' => ArabicText::forReader($v->text_ar, auth()->user()),
                'transliteration' => ArabicText::transliterationFor($v->transliteration, auth()->user()),
                'meaning' => (string) (($ar ? $v->phrase->meaning_ar : null) ?: $v->phrase->meaning_en),
            ])
            ->filter(fn (array $p): bool => $p['meaning'] !== '')
            ->unique('meaning')
            ->values();
    }
}
