<?php

namespace App\Services;

use App\Models\LessonPhrase;
use App\Models\PhraseVariant;
use App\Models\ReviewItem;
use App\Models\User;
use App\Support\ArabicText;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * F-040 spaced repetition, one engine for both apps. A phrase joins the learner's queue the first time they finish it and
 * comes back on an SM-2 schedule: "again" brings it back tomorrow, "hard", "good" and "easy" push it further out.
 * Only phrases the learner can still open and that still have a reviewed (published) variant are ever shown.
 */
class ReviewService
{
    public const GRADES = ['again' => 1, 'hard' => 3, 'good' => 4, 'easy' => 5];

    public const SESSION_SIZE = 20;

    public function __construct(private PhraseService $phrases) {}

    /** Adds a phrase to the queue, due tomorrow. Nothing changes when it is already there. */
    public function enqueuePhrase(User $user, LessonPhrase $phrase): void
    {
        DB::table('review_items')->insertOrIgnore([
            'user_id' => $user->id,
            'item_type' => ReviewItem::TYPE_PHRASE,
            'item_id' => $phrase->id,
            'ease' => 2.5,
            'interval_days' => 0,
            'repetitions' => 0,
            'lapses' => 0,
            'due_on' => $this->today($user)->addDay()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Today's review session: due items, oldest first, each with what the card shows.
     *
     * @return array{due_count: int, total: int, items: list<array{id: int, phrase_id: int, text_ar: string, transliteration: ?string, meaning: string, lesson: string, due_on: string}>}
     */
    public function session(User $user): array
    {
        $today = $this->today($user)->toDateString();
        $due = ReviewItem::query()->where('user_id', $user->id)->where('item_type', ReviewItem::TYPE_PHRASE)
            ->whereDate('due_on', '<=', $today)->orderBy('due_on')->orderBy('id')->get();

        $phrases = LessonPhrase::query()->whereIn('id', $due->pluck('item_id'))->with('lesson.module')->get()->keyBy('id');
        $variants = PhraseVariant::query()->published()->whereIn('lesson_phrase_id', $due->pluck('item_id'))->get()->groupBy('lesson_phrase_id');
        $ar = app()->getLocale() === 'ar';

        $items = $due->filter(function (ReviewItem $item) use ($phrases, $variants, $user): bool {
            $phrase = $phrases->get($item->item_id);

            return $phrase !== null && $variants->has($phrase->id) && $this->phrases->canAccess($user, $phrase->lesson);
        })->values();

        return [
            'due_count' => $items->count(),
            'total' => ReviewItem::query()->where('user_id', $user->id)->count(),
            'items' => $items->take(self::SESSION_SIZE)->map(function (ReviewItem $item) use ($phrases, $variants, $ar, $user): array {
                $phrase = $phrases[$item->item_id];
                $variant = $variants[$phrase->id]->first();

                return [
                    'id' => $item->id,
                    'phrase_id' => $phrase->id,
                    'text_ar' => ArabicText::forReader($variant->text_ar, $user),
                    'transliteration' => ArabicText::transliterationFor($variant->transliteration, $user),
                    'meaning' => (string) (($ar ? $phrase->meaning_ar : null) ?: $phrase->meaning_en),
                    'lesson' => $phrase->lesson->tr('title'),
                    'due_on' => $item->due_on->toDateString(),
                ];
            })->all(),
        ];
    }

    /** Records how well the learner remembered and schedules the next review (SM-2). */
    public function grade(User $user, ReviewItem $item, string $grade): ReviewItem
    {
        abort_unless($item->user_id === $user->id, 404);
        if (! array_key_exists($grade, self::GRADES)) {
            throw ValidationException::withMessages(['grade' => __('Choose again, hard, good or easy.')]);
        }

        $q = self::GRADES[$grade];
        $ease = max(1.3, round($item->ease + 0.1 - (5 - $q) * (0.08 + (5 - $q) * 0.02), 2));

        if ($q < 3) {
            $repetitions = 0;
            $interval = 1;
            $lapses = $item->lapses + 1;
        } else {
            $repetitions = $item->repetitions + 1;
            $lapses = $item->lapses;
            $interval = match (true) {
                $repetitions === 1 => $grade === 'easy' ? 3 : 1,
                $repetitions === 2 => $grade === 'easy' ? 6 : 3,
                default => (int) round(max(1, $item->interval_days) * ($grade === 'hard' ? 1.2 : $ease) * ($grade === 'easy' ? 1.3 : 1)),
            };
            $interval = min(365, max(1, $interval));
        }

        $item->update([
            'ease' => $ease,
            'interval_days' => $interval,
            'repetitions' => $repetitions,
            'lapses' => $lapses,
            'due_on' => $this->today($user)->addDays($interval)->toDateString(),
            'last_reviewed_at' => now(),
        ]);

        return $item;
    }

    private function today(User $user): CarbonImmutable
    {
        return CarbonImmutable::now($user->timezone)->startOfDay();
    }
}
