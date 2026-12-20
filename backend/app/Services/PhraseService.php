<?php

namespace App\Services;

use App\Exceptions\PhraseReviewException;
use App\Models\Dialect;
use App\Models\Lesson;
use App\Models\LessonPhrase;
use App\Models\PhraseVariant;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Reads phrase content for a lesson (published variants only) and publishes variants through a reviewer. */
class PhraseService
{
    public const FALLBACK_ACCENT = 'msa';

    public function __construct(private GamificationService $gamification) {}

    /**
     * Record the phrase for today in the learner's timezone (once per phrase per day) and count the day for the streak.
     *
     * @return bool true when this call recorded it, false when it was already recorded today
     */
    public function complete(User $user, LessonPhrase $phrase, string $mode = 'listen'): bool
    {
        $inserted = DB::table('phrase_progress')->insertOrIgnore([
            'user_id' => $user->id,
            'lesson_phrase_id' => $phrase->id,
            'completed_on' => now($user->timezone)->toDateString(),
            'mode' => $mode,
            'score_percent' => null,
            'completed_at' => now(),
        ]);

        $this->gamification->recordActivity($user);
        // F-040: a finished phrase joins the learner's review queue (once).
        app(ReviewService::class)->enqueuePhrase($user, $phrase);

        return $inserted > 0;
    }

    /** Active enrollment in the lesson's course, or a free-preview lesson. */
    public function canAccess(User $user, Lesson $lesson): bool
    {
        return $lesson->is_preview
            || $user->activeEnrollments()->where('course_id', $lesson->module->course_id)->exists();
    }

    /**
     * One published variant per phrase (phrases with none are left out), each tagged with the accent used.
     * Accent order per phrase: the chosen accent, the learner's profile accent, then `msa`,
     * then every other accent by dialect sort. Drafts and in-review variants are never returned.
     *
     * @return Collection<int, PhraseVariant> variants with phrase, dialect, reviewer and words loaded
     */
    public function forLesson(Lesson $lesson, ?string $dialectCode, ?User $learner = null): Collection
    {
        $variants = PhraseVariant::query()
            ->published()
            ->whereHas('phrase', fn ($q) => $q->where('lesson_id', $lesson->id))
            ->with(['phrase', 'dialect', 'reviewer.tutorProfile', 'words'])
            ->get();

        $rank = $this->accentOrder($dialectCode, $learner);

        return $variants
            ->groupBy('lesson_phrase_id')
            ->map(fn (Collection $options) => $options->sortBy(fn (PhraseVariant $v): int => $rank[$v->dialect->code] ?? PHP_INT_MAX)->first())
            ->sortBy(fn (PhraseVariant $v): array => [$v->phrase->sort, $v->phrase->id])
            ->values();
    }

    /**
     * Accent codes that have a published variant in the lesson, in dialect sort order.
     *
     * @return array<int, string>
     */
    public function availableDialects(Lesson $lesson): array
    {
        return Dialect::query()
            ->whereIn('id', PhraseVariant::query()->published()
                ->whereHas('phrase', fn ($q) => $q->where('lesson_id', $lesson->id))
                ->select('dialect_id'))
            ->orderBy('sort')->orderBy('id')
            ->pluck('code')
            ->all();
    }

    /** @throws PhraseReviewException when the reviewer is not an active admin or a flagged content reviewer */
    public function publish(PhraseVariant $variant, User $reviewer, ?string $credentialEn = null, ?string $credentialAr = null): PhraseVariant
    {
        if (! $reviewer->canReviewContent()) {
            throw PhraseReviewException::reviewerRequired();
        }

        $variant->update([
            'status' => PhraseVariant::PUBLISHED,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'reviewer_credential_en' => $credentialEn,
            'reviewer_credential_ar' => $credentialAr,
        ]);

        return $variant;
    }

    public function unpublish(PhraseVariant $variant): PhraseVariant
    {
        $variant->update(['status' => PhraseVariant::DRAFT]);

        return $variant;
    }

    /** @return array<string, int> accent code => priority (lower wins) */
    private function accentOrder(?string $chosen, ?User $learner): array
    {
        $profileAccent = $learner?->studentProfile?->dialect?->code;
        $ordered = array_filter([$chosen, $profileAccent, self::FALLBACK_ACCENT]);
        $others = Dialect::query()->orderBy('sort')->orderBy('id')->pluck('code')->all();

        return array_flip(array_values(array_unique([...$ordered, ...$others])));
    }
}
