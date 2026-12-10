<?php

namespace App\Console\Commands;

use App\Models\Lesson;
use App\Models\LessonCaption;
use App\Support\DemoLessonVideoRenderer;
use App\Support\WebVtt;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * DEMO data for the lesson player (F-105), Lisan Pro demo lessons only: chapters, an English caption track (a DRAFT,
 * transcribed from the computer narration) and vocabulary, all taken from the timing file the narrated demo video was
 * made with (lisan:seed-lesson-demo). It also marks every lesson that carries demo notes as a DEMO lesson.
 * Never runs in production. Never touches Lisan Quran lessons: their player stays structure only until the board
 * approves content.
 */
class SeedLessonPlayerDemo extends Command
{
    protected $signature = 'lisan:seed-lesson-player-demo {--dry-run : Show what would change without writing anything}';

    protected $description = 'Fill the lesson player (chapters, DRAFT captions, vocabulary) for the narrated Lisan Pro DEMO lessons. Not for production.';

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Demo lesson content is never added in production.');

            return self::FAILURE;
        }

        $marked = Lesson::query()->where('is_demo', false)->where('content_en', 'like', '%'.SeedLessonDemo::MARKER_EN.'%');
        $toMark = $marked->count();

        $filled = 0;
        $missing = 0;
        $plans = [];
        foreach (Lesson::query()->whereNotNull('video_url')->with('module.course.track')->cursor() as $lesson) {
            if ($lesson->video_url !== SeedLessonDemo::narratedLink($lesson) || $lesson->module?->course?->track?->isQuran()) {
                continue;
            }
            $file = DemoLessonVideoRenderer::cuesPath(SeedLessonDemo::videoPath(basename(SeedLessonDemo::narratedLink($lesson))));
            if (! is_file($file)) {
                $missing++;

                continue;
            }
            $plans[] = [$lesson, self::plan(json_decode((string) file_get_contents($file), true)['slides'] ?? [])];
            $filled++;
        }

        $this->info("DEMO lessons to mark: {$toMark}. Lessons to fill: {$filled}.");
        if ($missing > 0) {
            $this->warn("{$missing} narrated demo lessons have no timing file yet. Run: php artisan lisan:seed-lesson-demo --fresh-videos");
        }
        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        DB::transaction(function () use ($marked, $plans): void {
            $marked->update(['is_demo' => true]);
            foreach ($plans as [$lesson, $plan]) {
                $lesson->forceFill(['is_demo' => true])->saveQuietly();
                $lesson->chapters()->delete();
                $lesson->chapters()->createMany($plan['chapters']);
                $lesson->vocabulary()->delete();
                $lesson->vocabulary()->createMany($plan['vocabulary']);
                LessonCaption::query()->updateOrCreate(
                    ['lesson_id' => $lesson->id, 'locale' => 'en'],
                    ['vtt' => $plan['vtt'], 'is_draft' => true],
                );
            }
        });

        return self::SUCCESS;
    }

    /**
     * @param  list<array{start: float, end: float, lines: list<array{style: string, text: string, gloss?: string}>, speech: list<array{voice: string, text: string, start: float, end: float}>}>  $slides
     * @return array{chapters: list<array<string, mixed>>, vocabulary: list<array<string, mixed>>, vtt: string}
     */
    public static function plan(array $slides): array
    {
        $chapters = [];
        $vocabulary = [];
        $cues = [];
        $last = count($slides) - 1;

        foreach ($slides as $i => $slide) {
            $lines = collect($slide['lines']);
            $eyebrow = (string) ($lines->firstWhere('style', 'eyebrow')['text'] ?? '');
            [$en, $ar] = match (true) {
                $i === 0 => ['Introduction', 'مقدمة'],
                str_starts_with($eyebrow, 'PHRASE') => [(string) ($lines->firstWhere('style', 'title')['text'] ?? $eyebrow), $lines->firstWhere('style', 'arabic-xl')['text'] ?? null],
                $eyebrow === 'REVIEW' => ['Review', 'مراجعة'],
                $i === $last => ['Well done', 'أحسنت'],
                default => [$eyebrow, null],
            };
            $chapters[] = ['starts_at' => (int) floor($slide['start']), 'title_en' => $en, 'title_ar' => $ar, 'sort' => $i];

            foreach ($lines->where('style', 'word') as $word) {
                $vocabulary[$word['text']] ??= ['term_ar' => $word['text'], 'meaning_en' => $word['gloss'] ?? '', 'sort' => count($vocabulary)];
            }
            foreach ($slide['speech'] as $line) {
                $cues[] = ['start' => (float) $line['start'], 'end' => (float) $line['end'], 'text' => $line['text']];
            }
        }

        return [
            'chapters' => $chapters,
            'vocabulary' => array_values($vocabulary),
            'vtt' => WebVtt::build($cues, 'DEMO captions, transcribed from the computer narration. DRAFT: not checked by a person.'),
        ];
    }
}
