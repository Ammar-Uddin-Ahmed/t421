<?php

namespace App\Services;

use App\Models\CourseMaterial;
use App\Models\Lesson;
use App\Models\LessonCaption;
use App\Models\LessonChapter;
use App\Models\LessonPosition;
use App\Models\LessonVocabulary;
use App\Models\User;
use App\Support\VideoEmbed;
use App\Support\WebVtt;

/**
 * The lesson player (F-105), the same for both apps and every surface: the video (D-3 rules: a child account never
 * gets a YouTube or Vimeo player), chapters, captions and the transcript made from them, vocabulary, materials,
 * exercises, who reviewed the lesson (F-039) and where the learner stopped last time.
 *
 * Captions are shown as a DRAFT until a person has checked them. A DEMO lesson is labelled as one and is never
 * served in production.
 */
class LessonPlayer
{
    /** Positions closer than this to the end are not resumed: the learner finished the video. */
    public const FINISHED_MARGIN = 5;

    public static function isServable(Lesson $lesson): bool
    {
        return ! ($lesson->is_demo && app()->environment('production'));
    }

    /**
     * @param  callable(LessonCaption): ?string|null  $captionUrl  link to the caption file (web); null leaves cues inline (apps).
     * @return array<string, mixed>
     */
    public function payload(Lesson $lesson, User $viewer, ?callable $captionUrl = null): array
    {
        $lesson->loadMissing(['chapters', 'captions', 'vocabulary', 'reviewer', 'quiz']);
        $video = VideoEmbed::forViewer($lesson->video_url, $viewer);
        $locale = app()->getLocale();

        $captions = $video === null ? collect() : $lesson->captions
            ->sortBy(fn (LessonCaption $c): int => (int) array_search($c->locale, LessonCaption::LOCALES, true))
            ->values();
        $transcriptTrack = $captions->firstWhere('locale', $locale) ?? $captions->first();

        return [
            'id' => $lesson->id,
            'title' => $lesson->tr('title'),
            'is_demo' => $lesson->is_demo,
            'video' => $video === null ? null : [
                'type' => $video->type,
                'third_party' => $video->isThirdParty(),
                'src' => $video->src, // what the web player loads (only after a click for YouTube or Vimeo)
                'url' => VideoEmbed::publicUrl($lesson->video_url),
            ],
            'chapters' => $video === null ? [] : $lesson->chapters->map(fn (LessonChapter $c): array => [
                'starts_at' => $c->starts_at,
                'clock' => WebVtt::clock($c->starts_at),
                'title' => $c->tr('title'),
            ])->all(),
            'captions' => $captions->map(fn (LessonCaption $c): array => array_filter([
                'locale' => $c->locale,
                'label' => $c->locale === 'ar' ? __('Arabic') : __('English'),
                'is_draft' => $c->is_draft,
                'url' => $captionUrl ? $captionUrl($c) : null,
                'cues' => $captionUrl ? null : WebVtt::parse($c->vtt),
            ], fn ($v) => $v !== null))->all(),
            'transcript' => $transcriptTrack === null ? null : [
                'locale' => $transcriptTrack->locale,
                'is_draft' => $transcriptTrack->is_draft,
                'cues' => WebVtt::parse($transcriptTrack->vtt),
            ],
            'vocabulary' => $lesson->vocabulary->map(fn (LessonVocabulary $v): array => [
                'term_ar' => $v->term_ar,
                'transliteration' => $v->transliteration,
                'meaning' => $v->tr('meaning'),
            ])->all(),
            'materials' => CourseMaterial::query()
                ->where('lesson_id', $lesson->id)->orderBy('id')->get()
                ->map(fn (CourseMaterial $m): array => ['id' => $m->id, 'title' => $m->title, 'type' => $m->type, 'url' => $m->url])->all(),
            'exercises' => [
                'quiz' => (bool) $lesson->quiz?->is_published,
                'phrases' => $lesson->phrases()->whereHas('variants', fn ($q) => $q->published())->exists(),
            ],
            'review' => [
                'reviewed' => $lesson->reviewed_at !== null,
                'reviewer' => $lesson->reviewer?->name,
                'reviewed_at' => $lesson->reviewed_at?->toDateString(),
            ],
            'resume_at' => $this->resumeAt($lesson, $viewer),
        ];
    }

    /** Where to start the video next time (0 when never watched or watched to the end). */
    public function resumeAt(Lesson $lesson, User $viewer): int
    {
        return (int) LessonPosition::query()->where('user_id', $viewer->id)->where('lesson_id', $lesson->id)->value('seconds');
    }

    /** Saves where the learner is. Reaching the end (within a few seconds of the video's length) starts over next time. */
    public function savePosition(Lesson $lesson, User $viewer, int $seconds, ?int $duration = null): int
    {
        $seconds = max(0, $seconds);
        if ($duration !== null && $duration > 0 && $seconds >= $duration - self::FINISHED_MARGIN) {
            $seconds = 0;
        }

        LessonPosition::query()->updateOrCreate(['user_id' => $viewer->id, 'lesson_id' => $lesson->id], ['seconds' => $seconds]);

        return $seconds;
    }
}
