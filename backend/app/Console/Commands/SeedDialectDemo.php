<?php

namespace App\Console\Commands;

use App\Enums\CefrLevel;
use App\Enums\CourseLevel;
use App\Models\Course;
use App\Models\Dialect;
use App\Models\PhraseVariant;
use App\Models\Track;
use App\Models\User;
use App\Services\PhraseService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * DEMO course skeletons per Arabic variety and CEFR level on Lisan Pro (F-030 Saudi/Gulf, F-031 Levantine, Egyptian
 * and Maghrebi, F-032 Modern Standard Arabic as an optional layer). For local testing only (docs/plan/20 s15).
 *
 * - One A1 course per variety with two modules, four lessons and everyday phrases from
 *   database/seeders/data/dialect-demo.php: a variant in the course's own accent plus the MSA one (the fallback accent).
 * - One A2 course per variety with its module outline and placeholder lessons: structure only.
 * - Every course is marked is_demo (never listed or opened in production) and its titles say DEMO; every lesson text
 *   starts with the DEMO marker. Phrases are DRAFTS with no reviewer, so learners see none until a native reviewer per
 *   accent publishes them, or --publish-phrases publishes them as "DEMO · not a real review" (local testing only).
 * - Arabic language only: no religious content. A course that already exists is left as it is (idempotent).
 *
 * Refuses to run in production.
 */
class SeedDialectDemo extends Command
{
    protected $signature = 'lisan:seed-dialect-demo
        {--publish-phrases : Publish the demo phrases as DEMO with an admin as reviewer, so the practice section shows}';

    protected $description = 'Create DEMO course skeletons per Arabic variety (MSA and dialects) and CEFR level. Not for production.';

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Refused: demo course content is never written in production.');

            return self::FAILURE;
        }

        $track = Track::where('code', Track::PRO)->first();
        if ($track === null) {
            $this->error('The Lisan Pro track does not exist yet; run the DemoSeeder first.');

            return self::FAILURE;
        }

        $data = require database_path('seeders/data/dialect-demo.php');
        $dialects = Dialect::whereIn('code', array_keys($data['varieties']))->get()->keyBy('code');
        $missing = array_diff(array_keys($data['varieties']), $dialects->keys()->all());
        if ($missing !== []) {
            $this->error('Missing accents: '.implode(', ', $missing).'. Run: php artisan db:seed --class=DialectSeeder');

            return self::FAILURE;
        }

        $created = 0;
        DB::transaction(function () use ($data, $dialects, $track, &$created): void {
            foreach ($data['varieties'] as $code => $names) {
                $levels = ['A1' => null, ...$data['outline']];
                foreach ($levels as $level => $outline) {
                    $course = $this->course($track, $dialects[$code], $names, CefrLevel::from($level));
                    if (! $course->wasRecentlyCreated) {
                        continue;
                    }
                    $created++;
                    $outline === null
                        ? $this->fillA1($course, $data['a1'], $dialects, $code)
                        : $this->fillOutline($course, $outline);
                }
            }
        });

        $this->line("Courses: {$created} DEMO variety courses created (existing ones kept).");

        if ($this->option('publish-phrases')) {
            $this->publishDemoPhrases();
        }

        $this->info('Done. DEMO variety courses written; their phrases stay drafts until a reviewer publishes them.');

        return self::SUCCESS;
    }

    /** The slug of the DEMO course for one variety and level, e.g. demo-gulf-a1. */
    public static function slug(string $dialectCode, CefrLevel $level): string
    {
        return 'demo-'.$dialectCode.'-'.strtolower($level->value);
    }

    /** @param array{0: string, 1: string} $names */
    private function course(Track $track, Dialect $dialect, array $names, CefrLevel $level): Course
    {
        $attributes = [
            'track_id' => $track->id,
            'dialect_id' => $dialect->id,
            'cefr_level' => $level,
            'title_en' => "DEMO · {$names[0]} {$level->value}",
            'title_ar' => "تجريبي · {$names[1]} {$level->value}",
            'summary_en' => SeedLessonDemo::MARKER_EN." {$names[0]}, CEFR {$level->value}: everyday phrases, speak first.",
            'summary_ar' => SeedLessonDemo::MARKER_AR." {$names[1]}، المستوى {$level->value}: عبارات يومية، والتحدث أولًا.",
            'level' => CourseLevel::Beginner,
            'audience' => 'adults',
            'duration_weeks' => 4,
            'price' => '0.00',
            'is_published' => true,
            'published_at' => now(),
            'is_demo' => true,
        ];
        // The per-app content scope (F-104), when that column exists: these are Arabic courses, Lisan Pro only.
        if (Schema::hasColumn('courses', 'app_scope')) {
            $attributes['app_scope'] = 'pro';
        }

        return Course::firstOrCreate(['slug' => self::slug($dialect->code, $level)], $attributes);
    }

    /**
     * @param  list<array{title: array{0: string, 1: string}, lessons: list<array<string, mixed>>}>  $modules
     * @param  Collection<string, Dialect>  $dialects
     */
    private function fillA1(Course $course, array $modules, $dialects, string $code): void
    {
        foreach ($modules as $m => $moduleData) {
            $module = $course->modules()->create(['title_en' => $moduleData['title'][0], 'title_ar' => $moduleData['title'][1], 'sort' => $m + 1]);
            foreach ($moduleData['lessons'] as $l => $lessonData) {
                $lesson = $module->lessons()->create([
                    'title_en' => $lessonData['title'][0],
                    'title_ar' => $lessonData['title'][1],
                    'content_en' => SeedLessonDemo::MARKER_EN."\n\nListen to each phrase, say it aloud, then compare it with Modern Standard Arabic.",
                    'content_ar' => SeedLessonDemo::MARKER_AR."\n\nاستمع إلى كل عبارة وردّدها بصوت عالٍ، ثم قارنها بالعربية الفصحى.",
                    'duration_minutes' => 10,
                    'is_preview' => $m === 0 && $l === 0,
                    'sort' => $l + 1,
                ]);
                foreach ($lessonData['phrases'] as $p => $phrase) {
                    $row = $lesson->phrases()->create(['sort' => $p + 1, 'meaning_en' => $phrase['meaning'][0], 'meaning_ar' => $phrase['meaning'][1]]);
                    foreach (array_unique([$code, Dialect::MSA]) as $variety) {
                        $row->variants()->create([
                            'dialect_id' => $dialects[$variety]->id,
                            'text_ar' => $phrase[$variety][0],
                            'transliteration' => $phrase[$variety][1],
                            'status' => PhraseVariant::DRAFT,
                        ]);
                    }
                }
            }
        }
    }

    /** @param list<array{0: string, 1: string}> $outline */
    private function fillOutline(Course $course, array $outline): void
    {
        foreach ($outline as $m => [$titleEn, $titleAr]) {
            $module = $course->modules()->create(['title_en' => $titleEn, 'title_ar' => $titleAr, 'sort' => $m + 1]);
            foreach ([1, 2] as $number) {
                $module->lessons()->create([
                    'title_en' => "{$titleEn} · lesson {$number}",
                    'title_ar' => "{$titleAr} · الدرس {$number}",
                    'content_en' => SeedLessonDemo::MARKER_EN."\n\nThis is a placeholder. The lesson will be written by a qualified native teacher and reviewed before it is published.",
                    'content_ar' => SeedLessonDemo::MARKER_AR."\n\nهذا نص مؤقت. سيكتب الدرسَ معلمٌ مؤهل من أهل اللهجة، ويُراجَع قبل نشره.",
                    'duration_minutes' => 10,
                    'sort' => $number,
                ]);
            }
        }
    }

    /** Publishes never-reviewed phrase variants of the DEMO variety courses with an admin and the credential "DEMO". */
    private function publishDemoPhrases(): void
    {
        $reviewer = User::query()->where('is_active', true)->get()->first(fn (User $user): bool => $user->isAdmin());
        if ($reviewer === null) {
            $this->warn('Phrases not published: there is no active admin to act as reviewer.');

            return;
        }

        $variants = PhraseVariant::query()
            ->where('status', PhraseVariant::DRAFT)
            ->whereNull('reviewed_by')
            ->whereHas('phrase.lesson.module.course', fn ($q) => $q->where('is_demo', true)->where('slug', 'like', 'demo-%'))
            ->get();

        $service = app(PhraseService::class);
        foreach ($variants as $variant) {
            $service->publish($variant, $reviewer, 'DEMO · not a real review', 'تجريبي · ليست مراجعة حقيقية');
        }

        $this->line("Phrases: {$variants->count()} demo variants published as DEMO.");
    }
}
