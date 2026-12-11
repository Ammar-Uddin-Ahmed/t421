<?php

namespace App\Console\Commands;

use App\Models\Course;
use App\Models\Dialect;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\PhraseVariant;
use App\Models\User;
use App\Services\PhraseService;
use App\Support\DemoLessonQuiz;
use App\Support\DemoLessonVideoRenderer;
use App\Support\DemoLessonVideoScript;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Fills the demo courses' lessons with DEMO content for local testing (docs/plan/20 s15, ground rules 3 and 4).
 *
 * - Lisan Pro lessons: lesson notes plus everyday/business phrases from database/seeders/data/lesson-demo-pro.php.
 *   Phrases are saved as DRAFTS: learners only see them after a qualified reviewer publishes them.
 * - Lisan Quran lessons: structure-only notes and quizzes. Their phrases are the single words and short fragments
 *   their narrated video reads (database/seeders/data/lesson-demo-quran.php), saved as DRAFTS like the Pro ones:
 *   an owner decision of 2026-12-10, so the Quran app can be tested with phrase practice. Never a whole verse.
 * - Lisan Pro lessons get a narrated DEMO slide video: each phrase in Arabic, slowly, word by word, read by the
 *   Windows voices (DemoLessonVideoScript and DemoLessonVideoRenderer; needs ffmpeg and Windows).
 * - Lisan Quran lessons with data in database/seeders/data/lesson-demo-quran.php (vocabulary, Nahw & Sarf and kids'
 *   courses) get the same kind of narrated DEMO video, of single words and short fragments only: an owner decision
 *   of 2026-12-10, made despite ground rule 3 so the Quran app can be tested with sound. Their notes and quizzes
 *   stay structure-only. A lesson without demo data keeps a plain DEMO title card.
 * - Every lesson without a quiz gets a short DEMO quiz (DemoLessonQuiz): built only from what its DEMO notes say;
 *   Quran lessons get questions on how the lesson works only.
 *
 * - With --publish-phrases: each demo phrase also gets an audio clip read by the Windows Arabic voice, and is
 *   published by an admin with the credential "DEMO", so the phrase practice section shows on the lesson page.
 *   An owner decision of 2026-12-10 for local testing only; real phrases still need a qualified reviewer.
 *
 * Every text starts with "DEMO CONTENT". Only placeholder text and empty or demo video links are replaced, and a
 * lesson that already has a quiz keeps it, so anything an admin has written is kept. Refuses to run in production.
 * Use --dry-run to see the plan first.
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

    /** The Windows voices that read the narrated lesson videos (English, and Saudi Arabic). */
    public const VOICES = ['en' => 'Zira', 'ar' => 'Naayf'];

    protected $signature = 'lisan:seed-lesson-demo
        {--dry-run : Show what would change without writing anything}
        {--ffmpeg=ffmpeg : Path to the ffmpeg executable used for the demo videos}
        {--fresh-videos : Make the narrated lesson videos again, even if they exist}
        {--publish-phrases : Give each demo phrase a voice clip and publish it as DEMO so learners can practise it}';

    protected $description = 'Fill demo lessons with DEMO notes, draft phrases, demo videos and short demo quizzes. Not for production.';

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Refused: demo lesson content is never written in production.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $proData = require database_path('seeders/data/lesson-demo-pro.php');
        $quranData = require database_path('seeders/data/lesson-demo-quran.php');
        $dialects = Dialect::whereIn('code', ['msa', 'gulf'])->pluck('id', 'code');
        $courses = Course::with(['track', 'modules' => fn ($q) => $q->orderBy('sort'), 'modules.lessons' => fn ($q) => $q->orderBy('sort'), 'modules.lessons.phrases', 'modules.lessons.quiz'])
            ->orderBy('id')->get();

        $rows = [];
        $plan = [];

        foreach ($courses as $course) {
            $isQuran = $course->track?->isQuran() ?? false;
            $courseData = ($isQuran ? $quranData : $proData)[$course->slug] ?? null;
            $card = self::cardLink($course);
            $counts = ['lessons' => 0, 'notes' => 0, 'kept' => 0, 'videos' => 0, 'phrases' => 0, 'variants' => 0, 'quizzes' => 0];
            $courseLessons = $courseData === null ? [] : array_merge(...array_values($courseData));

            foreach ($course->modules->values() as $m => $module) {
                foreach ($module->lessons->values() as $l => $lesson) {
                    $counts['lessons']++;
                    $lessonData = $courseData[$m][$l] ?? null;
                    $change = ['lesson' => $lesson, 'video' => null, 'content' => null, 'transcript' => null, 'phrases' => [], 'narrated' => null, 'quiz' => null];
                    $video = $card;
                    if ($lessonData !== null) {
                        $video = self::narratedLink($lesson);
                        $change['narrated'] = ['data' => $lessonData, 'course' => $course, 'module' => $module, 'number' => $l + 1, 'total' => $module->lessons->count()];
                        $change['transcript'] = DemoLessonVideoScript::transcript($lessonData);
                    }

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

                    foreach (($lessonData['phrases'] ?? []) as $sort => $phrase) {
                        if ($lesson->phrases->contains('meaning_en', $phrase['meaning'][0])) {
                            continue;
                        }
                        $change['phrases'][] = [$sort + 1, $phrase];
                        $counts['phrases']++;
                        $counts['variants'] += isset($phrase['gulf']) ? 2 : 1;
                    }

                    if ($lesson->quiz === null || str_starts_with((string) $lesson->quiz->title_en, 'DEMO')) {
                        $change['quiz'] = $lessonData !== null
                            ? DemoLessonQuiz::forLesson($lessonData, $lesson->id)
                            : ($lessonData === null
                                ? DemoLessonQuiz::structureOnly($lesson->id)
                                : DemoLessonQuiz::pro($courseLessons, self::dataIndex($courseData, $m, $l), $lesson->id));
                        $counts['quizzes']++;
                    }

                    $plan[] = $change;
                }
            }

            $rows[] = [$course->track?->code, $course->slug, $counts['lessons'], $counts['notes'], $counts['kept'], $counts['videos'], $counts['phrases'], $counts['variants'], $counts['quizzes']];
        }

        $this->table(['Track', 'Course', 'Lessons', 'Notes written', 'Notes kept (edited)', 'Video links set', 'Draft phrases', 'Draft variants', 'Demo quizzes'], $rows);
        $this->line('Quran lessons: structure-only notes and quizzes; their phrases are the words their narrated DEMO video reads. Phrases are drafts until a reviewer publishes them (or --publish-phrases).');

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
                    'transcript_en' => $change['transcript'][0] ?? null,
                    'transcript_ar' => $change['transcript'][1] ?? null,
                    'video_url' => $change['video'],
                ], fn ($value) => $value !== null);
                $lesson->forceFill($attributes)->save();

                if ($change['quiz'] !== null) {
                    $quiz = $lesson->quiz()->first();
                    $replaceDemoQuiz = $quiz === null || str_starts_with((string) $quiz->title_en, 'DEMO');

                    if ($replaceDemoQuiz && $quiz !== null) {
                        $quiz->questions()->delete();
                        $quiz->forceFill([
                            'title_en' => $change['quiz']['title_en'],
                            'title_ar' => $change['quiz']['title_ar'],
                            'pass_percent' => 70,
                            'points_reward' => 20,
                            'is_published' => true,
                        ])->save();
                    } elseif ($replaceDemoQuiz) {
                        $quiz = $lesson->quiz()->create([
                            'title_en' => $change['quiz']['title_en'],
                            'title_ar' => $change['quiz']['title_ar'],
                            'pass_percent' => 70,
                            'points_reward' => 20,
                            'is_published' => true,
                        ]);
                    }
                    if ($replaceDemoQuiz) {
                        foreach ($change['quiz']['questions'] as $sort => $question) {
                            $quiz->questions()->create([...$question, 'sort' => $sort]);
                        }
                    }
                }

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

        $this->makeVideos($courses, $plan);

        if ($this->option('publish-phrases')) {
            $this->publishDemoPhrases();
        }

        $this->info('Done. Demo lesson content written.');

        return self::SUCCESS;
    }

    /** Folder on the local disk for the demo phrase clips (the admin's audio upload uses phrase-audio too). */
    public const PHRASE_AUDIO_DIR = 'phrase-audio';

    /**
     * Gives every never-reviewed phrase variant on a DEMO lesson a voice clip (Windows Arabic voice, MP3 on the
     * private local disk) and publishes it with an admin as reviewer and the credential "DEMO". Variants an admin
     * has reviewed, or on lessons an admin has written, are left alone. A clip that already exists is kept.
     */
    private function publishDemoPhrases(): void
    {
        $reviewer = User::query()->where('is_active', true)->get()->first(fn (User $user): bool => $user->isAdmin());
        if ($reviewer === null) {
            $this->warn('Phrases not published: there is no active admin to act as reviewer.');

            return;
        }
        if (! DemoLessonVideoRenderer::canSpeak()) {
            $this->warn('Phrases not published: the Windows voices are needed for the audio clips.');

            return;
        }

        $variants = PhraseVariant::query()
            ->where('status', PhraseVariant::DRAFT)
            ->whereNull('reviewed_by')
            ->whereHas('phrase.lesson', fn ($q) => $q->where('content_en', 'like', self::MARKER_EN.'%'))
            ->get();

        $renderer = new DemoLessonVideoRenderer((string) $this->option('ffmpeg'), self::VOICES);
        $work = sys_get_temp_dir().'/lisan-phrases-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($work);

        try {
            $missing = $variants->filter(fn (PhraseVariant $v): bool => ! is_file(Storage::disk('local')->path(self::phraseAudioPath($v))));
            if ($missing->isNotEmpty()) {
                $renderer->speakLines($missing->map(fn (PhraseVariant $v): array => [
                    'text' => $v->text_ar, 'voice' => 'ar', 'rate' => 0.85, 'out' => "{$work}/{$v->id}.wav",
                ])->values()->all(), $work);
                foreach ($missing as $variant) {
                    $renderer->toMp3("{$work}/{$variant->id}.wav", Storage::disk('local')->path(self::phraseAudioPath($variant)));
                }
            }
        } finally {
            File::deleteDirectory($work);
        }

        $service = app(PhraseService::class);
        foreach ($variants as $variant) {
            $variant->forceFill(['audio_path' => self::phraseAudioPath($variant)])->save();
            $service->publish($variant, $reviewer, 'DEMO · not a real review', 'تجريبي · ليست مراجعة حقيقية');
        }

        $this->line("Phrases: {$variants->count()} demo variants given audio ({$missing->count()} new clips) and published as DEMO.");
    }

    /** Where a demo phrase clip is kept, relative to the local disk. */
    public static function phraseAudioPath(PhraseVariant $variant): string
    {
        return self::PHRASE_AUDIO_DIR."/demo-variant-{$variant->id}.mp3";
    }

    /**
     * Where lesson $l of module $m sits in the course's demo data, counting every lesson of the modules before it.
     *
     * @param  list<list<array<string, mixed>>>  $courseData
     */
    private static function dataIndex(array $courseData, int $m, int $l): int
    {
        return array_sum(array_map('count', array_slice($courseData, 0, $m))) + $l;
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

    /** The plain title-card video of a course (Lisan Quran lessons, and Pro lessons without demo data). */
    public static function cardLink(Course $course): string
    {
        return '/'.self::VIDEO_DIR.'/'.$course->slug.'.mp4';
    }

    /** The narrated demo video of one lesson. */
    public static function narratedLink(Lesson $lesson): string
    {
        return '/'.self::VIDEO_DIR.'/lesson-'.$lesson->id.'.mp4';
    }

    /**
     * Makes the video files (generated locally, no third-party footage, not committed to git):
     * a narrated slide video for each lesson with demo data, and a title card for every course.
     * If a narrated video cannot be made (no Windows voices, say), that lesson falls back to its course's title card.
     *
     * @param  iterable<Course>  $courses
     * @param  list<array{lesson: Lesson, video: ?string, narrated: ?array{data: array, course: Course, module: Module, number: int, total: int}}>  $plan
     */
    private function makeVideos(iterable $courses, array $plan): void
    {
        $ffmpeg = (string) $this->option('ffmpeg');
        $check = new Process([$ffmpeg, '-version']);
        $check->run();

        if (! $check->isSuccessful()) {
            $this->warn('ffmpeg not found: video links are set, but the demo video files were not generated. Use --ffmpeg=PATH.');

            return;
        }

        $this->makeCards($ffmpeg, $courses);

        $narrated = array_values(array_filter($plan, fn ($change) => $change['narrated'] !== null && $change['video'] !== null));
        if ($narrated === []) {
            return;
        }

        if (! DemoLessonVideoRenderer::canSpeak()) {
            $this->warn('The narrated lesson videos need the Windows voices; these lessons use their course title card instead.');
            $this->fallBackToCards($narrated);

            return;
        }

        $this->line('Making '.count($narrated).' narrated lesson videos (Windows voices: '.self::VOICES['en'].' and '.self::VOICES['ar'].')…');
        $renderer = new DemoLessonVideoRenderer($ffmpeg, self::VOICES);
        $failed = [];

        $this->withProgressBar($narrated, function (array $change) use ($renderer, &$failed): void {
            $target = self::videoPath(basename(self::narratedLink($change['lesson'])));
            if (is_file($target) && ! $this->option('fresh-videos')) {
                return;
            }

            $n = $change['narrated'];
            try {
                $slides = DemoLessonVideoScript::slides($n['data'], $n['course']->title_en, $n['module']->title_en, $n['number'], $n['total']);
                $renderer->render($slides, $n['course']->title_en, $target, $n['course']->track?->isQuran() ? 'LISAN QURAN' : 'LISAN PRO');
            } catch (RuntimeException $e) {
                $failed[] = [$change, $e->getMessage()];
            }
        });
        $this->newLine();

        foreach ($failed as [$change, $message]) {
            $this->warn("Lesson {$change['lesson']->id}: {$message}");
        }
        $this->fallBackToCards(array_column($failed, 0));
    }

    /**
     * @param  list<array{lesson: Lesson, narrated: array{course: Course}}>  $changes
     */
    private function fallBackToCards(array $changes): void
    {
        foreach ($changes as $change) {
            $change['lesson']->forceFill(['video_url' => self::cardLink($change['narrated']['course'])])->save();
        }
    }

    /**
     * One plain title-card video per course, with a running clock.
     *
     * @param  iterable<Course>  $courses
     */
    private function makeCards(string $ffmpeg, iterable $courses): void
    {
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
