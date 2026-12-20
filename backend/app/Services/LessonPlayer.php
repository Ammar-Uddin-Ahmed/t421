<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonPlaybackPosition;
use App\Support\VideoEmbed;
use Illuminate\Support\Facades\Storage;

/**
 * F-105 lesson player, one payload for the API (both apps) and the web lesson page (both sites): chapters, caption
 * tracks (WebVTT files an admin uploads), the transcript in English and Arabic, the course playlist with each lesson's
 * completed and locked state from LessonGate, and the place to resume. A locked lesson gives nothing but its title.
 */
class LessonPlayer
{
    public const CAPTION_LANGUAGES = ['en' => 'English', 'ar' => 'العربية'];

    public function __construct(private LessonGate $gate) {}

    /**
     * @return array{
     *     lesson_id: int, locked: bool, chapters: list<array{start_seconds: int, title: string}>,
     *     captions: list<array{lang: string, label: string, url: string}>, transcript: array{en: ?string, ar: ?string},
     *     resume_seconds: int, playlist: list<array{id: int, title: string, module: string, duration_minutes: int, completed: bool, locked: bool, current: bool}>,
     *     previous_lesson_id: ?int, next_lesson_id: ?int
     * }
     */
    public function forLesson(Enrollment $enrollment, Lesson $lesson): array
    {
        $states = $this->gate->states($enrollment);
        $locked = (bool) ($states->get($lesson->id)['locked'] ?? false);
        $completed = $enrollment->completedLessons()->pluck('lessons.id')->all();

        $playlist = [];
        foreach ($enrollment->course->modules as $module) {
            foreach ($module->lessons as $item) {
                $playlist[] = [
                    'id' => $item->id,
                    'title' => $item->tr('title'),
                    'module' => $module->tr('title'),
                    'duration_minutes' => $item->duration_minutes,
                    'completed' => in_array($item->id, $completed, true),
                    'locked' => (bool) ($states->get($item->id)['locked'] ?? false),
                    'current' => $item->id === $lesson->id,
                ];
            }
        }
        $index = collect($playlist)->search(fn (array $item): bool => $item['current']);

        return [
            'lesson_id' => $lesson->id,
            'locked' => $locked,
            'chapters' => $locked ? [] : self::chapters($lesson),
            'captions' => $locked ? [] : self::captions($lesson),
            'transcript' => [
                'en' => $locked ? null : ($lesson->transcript_en ?: null),
                'ar' => $locked ? null : ($lesson->transcript_ar ?: null),
            ],
            'resume_seconds' => $locked ? 0 : (int) LessonPlaybackPosition::query()
                ->where('enrollment_id', $enrollment->id)->where('lesson_id', $lesson->id)->value('position_seconds'),
            'playlist' => $playlist,
            'previous_lesson_id' => $index > 0 ? $playlist[$index - 1]['id'] : null,
            'next_lesson_id' => $index !== false ? ($playlist[$index + 1]['id'] ?? null) : null,
        ];
    }

    /** @return list<array{start_seconds: int, title: string}> in time order, localised */
    public static function chapters(Lesson $lesson): array
    {
        return collect($lesson->chapters ?? [])
            ->filter(fn ($chapter): bool => is_array($chapter) && isset($chapter['start_seconds']) && filled($chapter['title_en'] ?? null))
            ->map(fn (array $chapter): array => [
                'start_seconds' => max(0, (int) $chapter['start_seconds']),
                'title' => app()->getLocale() === 'ar' && filled($chapter['title_ar'] ?? null) ? $chapter['title_ar'] : $chapter['title_en'],
            ])
            ->sortBy('start_seconds')
            ->values()
            ->all();
    }

    /** @return list<array{lang: string, label: string, url: string}> */
    public static function captions(Lesson $lesson): array
    {
        $tracks = [];
        foreach (self::CAPTION_LANGUAGES as $lang => $label) {
            $path = $lesson->{"captions_{$lang}_path"};
            if (filled($path)) {
                $tracks[] = ['lang' => $lang, 'label' => $label, 'url' => Storage::disk('public')->url($path)];
            }
        }

        return $tracks;
    }

    /** Captions only apply to a self-hosted video file; a YouTube or Vimeo player brings its own. */
    public static function captionsApply(Lesson $lesson): bool
    {
        return VideoEmbed::from($lesson->video_url)?->isThirdParty() === false;
    }

    public function savePosition(Enrollment $enrollment, Lesson $lesson, int $seconds): void
    {
        LessonPlaybackPosition::query()->updateOrCreate(
            ['enrollment_id' => $enrollment->id, 'lesson_id' => $lesson->id],
            ['position_seconds' => max(0, $seconds)],
        );
    }

    /** True when the text is a WebVTT file (a byte-order mark is allowed before the "WEBVTT" signature). */
    public static function isWebVtt(string $contents): bool
    {
        return preg_match('/^(\xEF\xBB\xBF)?WEBVTT(\s|$)/', $contents) === 1;
    }
}
