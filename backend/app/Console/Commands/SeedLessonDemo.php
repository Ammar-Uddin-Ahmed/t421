<?php

namespace App\Console\Commands;

use App\Models\Course;
use App\Models\Dialect;
use App\Models\Lesson;
use App\Models\PhraseVariant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * Fills the demo courses' lessons with DEMO content for local testing (docs/plan/20 s15, ground rules 3 and 4).
 *
 * - Lisan Pro lessons: lesson notes plus everyday/business phrases from database/seeders/data/lesson-demo-pro.php.
 *   Phrases are saved as DRAFTS: learners only see them after a qualified reviewer publishes them.
 * - Lisan Quran lessons: structure-only notes. No Quran, hadith or other religious text is written.
 * - Every lesson gets a locally generated DEMO title-card video (needs ffmpeg; skipped if it is missing).
 *
 * Every text starts with "DEMO CONTENT". Only placeholder text and empty or demo video links are replaced, so
 * anything an admin has written is kept. Refuses to run in production. Use --dry-run to see the plan first.
 */
class SeedLessonDemo extends Command
{
    public const MARKER_EN = 'DEMO CONTENT · sample text for testing, replace before launch.';

    public const MARKER_AR = 'محتوى تجريبي · نص للاختبار فقط، يُستبدل قبل الإطلاق.';

    public const VIDEO_DIR = 'demo-media';

    /** Length of each demo video in seconds: long enough to try seeking forwards and backwards. */
    public const VIDEO_SECONDS = 90;

    /**
     * Where a demo video file is kept: storage/app/demo-media (not public/, so it is served by
     * DemoMediaController, which supports HTTP Range and therefore seeking).
     */
    public static function videoPath(string $file = ''): string
    {
        return storage_path('app/'.self::VIDEO_DIR.($file === '' ? '' : '/'.basename($file)));
    }

    protected $signature = 'lisan:seed-lesson-demo
        {--dry-run : Show what would change without writing anything}
        {--ffmpeg=ffmpeg : Path to the ffmpeg executable used for the demo videos}';

    protected $description = 'Fill demo lessons with DEMO notes, draft phrases (Lisan Pro only) and demo videos. Not for production.';

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Refused: demo lesson content is never written in production.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $proData = require database_path('seeders/data/lesson-demo-pro.php');
        $dialects = Dialect::whereIn('code', ['msa', 'gulf'])->pluck('id', 'code');
        $courses = Course::with(['track', 'modules' => fn ($q) => $q->orderBy('sort'), 'modules.lessons' => fn ($q) => $q->orderBy('sort'), 'modules.lessons.phrases'])
            ->orderBy('id')->get();

        $rows = [];
        $plan = [];

        foreach ($courses as $course) {
            $isQuran = $course->track?->isQuran() ?? false;
            $courseData = $isQuran ? null : ($proData[$course->slug] ?? null);
            $video = '/'.self::VIDEO_DIR.'/'.$course->slug.'.mp4';
            $counts = ['lessons' => 0, 'notes' => 0, 'kept' => 0, 'videos' => 0, 'phrases' => 0, 'variants' => 0];

            foreach ($course->modules->values() as $m => $module) {
                foreach ($module->lessons->values() as $l => $lesson) {
                    $counts['lessons']++;
                    $lessonData = $courseData[$m][$l] ?? null;
                    $change = ['lesson' => $lesson, 'video' => null, 'content' => null, 'phrases' => []];

                    if ($this->isPlaceholder($lesson)) {
                        $change['content'] = $isQuran || $lessonData === null
                            ? $this->structureOnlyNotes($module->title_en, $module->title_ar, $l + 1, $module->lessons->count())
                            : $this->proNotes($lessonData);
                        $counts['notes']++;
                    } else {
                        $counts['kept']++;
                    }

                    if ($lesson->video_url === null || str_starts_with($lesson->video_url, '/'.self::VIDEO_DIR.'/')) {
                        $change['video'] = $video;
                        $counts['videos'] += $lesson->video_url === $video ? 0 : 1;
                    }

                    foreach (($isQuran ? [] : ($lessonData['phrases'] ?? [])) as $sort => $phrase) {
                        if ($lesson->phrases->contains('meaning_en', $phrase['meaning'][0])) {
                            continue;
                        }
                        $change['phrases'][] = [$sort + 1, $phrase];
                        $counts['phrases']++;
                        $counts['variants'] += isset($phrase['gulf']) ? 2 : 1;
                    }

                    $plan[] = $change;
                }
            }

            $rows[] = [$course->track?->code, $course->slug, $counts['lessons'], $counts['notes'], $counts['kept'], $counts['videos'], $counts['phrases'], $counts['variants']];
        }

        $this->table(['Track', 'Course', 'Lessons', 'Notes written', 'Notes kept (edited)', 'Video links set', 'Draft phrases', 'Draft variants'], $rows);
        $this->line('Quran lessons: structure-only notes, no phrases, no religious text. Phrases are drafts until a reviewer publishes them.');

        if ($dryRun) {
            $sample = collect($plan)->first(fn ($c) => $c['content'] !== null);
            if ($sample) {
                $this->newLine();
                $this->line('Sample notes for "'.$sample['lesson']->title_en.'":');
                $this->line($sample['content'][0]);
            }
            $this->newLine();
            $this->warn('Dry run: nothing was written.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($plan, $dialects): void {
            foreach ($plan as $change) {
                /** @var Lesson $lesson */
                $lesson = $change['lesson'];
                $attributes = array_filter([
                    'content_en' => $change['content'][0] ?? null,
                    'content_ar' => $change['content'][1] ?? null,
                    'video_url' => $change['video'],
                ], fn ($value) => $value !== null);
                $lesson->forceFill($attributes)->save();

                foreach ($change['phrases'] as [$sort, $phrase]) {
                    $row = $lesson->phrases()->create([
                        'sort' => $sort,
                        'meaning_en' => $phrase['meaning'][0],
                        'meaning_ar' => $phrase['meaning'][1],
                        'tip_en' => $phrase['tip'] ?? null,
                    ]);

                    [$text, $transliteration, $words] = $phrase['msa'];
                    if ($dialects->has('msa')) {
                        $variant = $row->variants()->create(['dialect_id' => $dialects['msa'], 'text_ar' => $text, 'transliteration' => $transliteration, 'status' => PhraseVariant::DRAFT]);
                        foreach ($words as $position => [$word, $gloss]) {
                            $variant->words()->create(['position' => $position + 1, 'text_ar' => $word, 'gloss_en' => $gloss]);
                        }
                    }

                    if (isset($phrase['gulf']) && $dialects->has('gulf')) {
                        $row->variants()->create(['dialect_id' => $dialects['gulf'], 'text_ar' => $phrase['gulf'][0], 'transliteration' => $phrase['gulf'][1], 'status' => PhraseVariant::DRAFT]);
                    }
                }
            }
        });

        $this->makeVideos($courses);
        $this->info('Done. Demo lesson content written.');

        return self::SUCCESS;
    }

    /** Text the demo seeder or this command wrote; anything else was written by an admin and is kept. */
    private function isPlaceholder(Lesson $lesson): bool
    {
        $content = trim((string) $lesson->content_en);

        return $content === ''
            || str_starts_with($content, self::MARKER_EN)
            || preg_match('/^Lesson \d+ of “.*”\./u', $content) === 1;
    }

    /**
     * @param  array{focus: array{string, string}, goal: array{string, string}}  $lesson
     * @return array{string, string}
     */
    private function proNotes(array $lesson): array
    {
        return [
            self::MARKER_EN."\n\n{$lesson['focus'][0]}\n\nGoal: {$lesson['goal'][0]}\n\nHow to study this lesson:\n1. Watch the lesson video.\n2. Read these notes.\n3. Use what you learned in your weekly live class with your tutor.",
            self::MARKER_AR."\n\n{$lesson['focus'][1]}\n\nالهدف: {$lesson['goal'][1]}\n\nكيف تدرس هذا الدرس:\n١. شاهد فيديو الدرس.\n٢. اقرأ هذه الملاحظات.\n٣. استخدم ما تعلمته في الحصة المباشرة الأسبوعية مع مدرّسك.",
        ];
    }

    /** @return array{string, string} */
    private function structureOnlyNotes(string $moduleEn, string $moduleAr, int $number, int $total): array
    {
        return [
            self::MARKER_EN."\n\n{$moduleEn} · lesson {$number} of {$total}.\n\nThis is a placeholder. The teaching content for this lesson will be written by a qualified teacher and reviewed before it is published.\n\nHow this lesson will work:\n1. Watch the lesson video.\n2. Read the lesson notes.\n3. Take the short quiz, then bring your questions to the weekly live class.",
            self::MARKER_AR."\n\n{$moduleAr} · الدرس {$number} من {$total}.\n\nهذا نص مؤقت. سيكتب محتوى هذا الدرس معلم مؤهل، وتتم مراجعته قبل نشره.\n\nكيف سيعمل هذا الدرس:\n١. شاهد فيديو الدرس.\n٢. اقرأ ملاحظات الدرس.\n٣. أجب عن الاختبار القصير، ثم أحضر أسئلتك إلى الحصة المباشرة الأسبوعية.",
        ];
    }

    /**
     * Whether an existing demo video already has the expected length (older, shorter demo videos are remade).
     */
    private function hasDuration(string $ffmpeg, string $file, int $seconds): bool
    {
        $probe = new Process([$ffmpeg, '-hide_banner', '-i', $file]);
        $probe->run();

        return (bool) preg_match('/Duration: (\d+):(\d+):(\d+)/', $probe->getErrorOutput(), $m)
            && ((int) $m[1] * 3600 + (int) $m[2] * 60 + (int) $m[3]) === $seconds;
    }

    /**
     * One plain title-card video per course, generated locally (no third-party footage). Not committed to git.
     *
     * @param  iterable<Course>  $courses
     */
    private function makeVideos(iterable $courses): void
    {
        $ffmpeg = (string) $this->option('ffmpeg');
        $check = new Process([$ffmpeg, '-version']);
        $check->run();

        if (! $check->isSuccessful()) {
            $this->warn('ffmpeg not found: video links are set, but the demo video files were not generated. Use --ffmpeg=PATH.');

            return;
        }

        $dir = self::videoPath();
        File::ensureDirectoryExists($dir);
        $font = collect(['C:/Windows/Fonts/arial.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf', '/System/Library/Fonts/Supplemental/Arial.ttf'])->first(fn ($f) => is_file($f));
        $fontOption = $font ? "fontfile='".str_replace(':', '\\:', $font)."':" : '';
        $seconds = self::VIDEO_SECONDS;

        foreach ($courses as $course) {
            $target = self::videoPath("{$course->slug}.mp4");
            if (is_file($target) && $this->hasDuration($ffmpeg, $target, $seconds)) {
                continue;
            }

            $textFile = tempnam(sys_get_temp_dir(), 'lisan-demo-');
            file_put_contents($textFile, "DEMO VIDEO\n\n{$course->title_en}\n\nReplace with the real lesson video\nin Admin > Lessons > Video URL");
            $textOption = str_replace(':', '\\:', str_replace('\\', '/', $textFile));
            $title = "drawtext={$fontOption}textfile='{$textOption}':expansion=none:fontcolor=0xE0C78F:fontsize=40:line_spacing=14:x=(w-text_w)/2:y=(h-text_h)/2";
            // A running clock, so it is easy to see that seeking moved the video.
            $clock = "drawtext={$fontOption}text='%{pts\\:hms}':fontcolor=0xFFFFFF:fontsize=34:x=(w-text_w)/2:y=h-90";

            // A keyframe every second (-g 10 at 10 fps), so the player can jump to any second.
            $process = new Process([$ffmpeg, '-y', '-loglevel', 'error', '-f', 'lavfi', '-i', "color=c=0x063F33:s=1280x720:d={$seconds}:r=10",
                '-vf', "{$title},{$clock}", '-c:v', 'libx264', '-pix_fmt', 'yuv420p', '-crf', '32', '-g', '10', '-keyint_min', '10',
                '-movflags', '+faststart', $target]);
            $process->setTimeout(300)->run();
            @unlink($textFile);

            $process->isSuccessful()
                ? $this->line('Video: storage/app/'.self::VIDEO_DIR."/{$course->slug}.mp4")
                : $this->warn("Could not generate the video for {$course->slug}: ".trim($process->getErrorOutput()));
        }
    }
}
