<?php

namespace App\Services;

use App\Enums\ContentArea;
use App\Enums\ContentStatus;
use App\Models\ContentApproval;
use App\Models\ContentItem;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Track;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Tajweed rules course (F-014) on the existing course, lesson and quiz models. The software builds the structure only:
 * modules and lessons named after the rules, an unpublished quiz per lesson (theory, practice, test), and for each
 * lesson a draft Tajweed content item that a qualified author writes and the board's tajweed scholars approve. A
 * lesson's text is shown only once its item is published, with the names of the scholars who approved it.
 */
class TajweedCourse
{
    public const SLUG = 'tajweed-rules';

    /** @var list<array{0: string, 1: string, 2: list<array{0: string, 1: string, 2: string}>}> module en, ar, lessons [key, en, ar] */
    private const OUTLINE = [
        ['Foundations', 'الأساسيات', [
            ['intro', 'What tajweed is', 'ما التجويد'],
            ['makharij', 'Where the letters come from (makharij)', 'مخارج الحروف'],
            ['sifaat', 'Qualities of the letters (sifaat)', 'صفات الحروف'],
        ]],
        ['Noon sakinah and tanween', 'النون الساكنة والتنوين', [
            ['izhar', 'Izhar', 'الإظهار'],
            ['idgham', 'Idgham', 'الإدغام'],
            ['iqlab', 'Iqlab', 'الإقلاب'],
            ['ikhfa', 'Ikhfa', 'الإخفاء'],
        ]],
        ['Meem sakinah', 'الميم الساكنة', [
            ['meem_sakinah', 'Ikhfa, idgham and izhar shafawi', 'الإخفاء والإدغام والإظهار الشفوي'],
        ]],
        ['Ghunnah and qalqalah', 'الغنّة والقلقلة', [
            ['ghunnah', 'Ghunnah', 'الغنّة'],
            ['qalqalah', 'Qalqalah', 'القلقلة'],
        ]],
        ['Madd', 'المدود', [
            ['madd_natural', 'Natural madd', 'المد الطبيعي'],
            ['madd_long', 'Longer madd', 'المدود الفرعية'],
        ]],
        ['Stopping and starting', 'الوقف والابتداء', [
            ['waqf', 'Stopping signs', 'علامات الوقف'],
        ]],
    ];

    /** Builds the course once (unpublished) with draft content items for review. Running it again changes nothing. */
    public function build(User $author): Course
    {
        $track = Track::query()->where('code', Track::QURAN)->first() ?? throw new RuntimeException('The Quran track does not exist yet.');
        $existing = Course::query()->where('slug', self::SLUG)->first();
        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($track, $author): Course {
            $course = Course::query()->create([
                'track_id' => $track->id,
                'slug' => self::SLUG,
                'title_en' => 'Tajweed rules',
                'title_ar' => 'أحكام التجويد',
                'summary_en' => 'Theory, practice and a test for each rule. Every lesson is reviewed by named scholars before it opens.',
                'summary_ar' => 'شرح وتطبيق واختبار لكل حكم. يراجع كل درسٍ علماءُ مسمَّون قبل فتحه.',
                'audience' => 'all',
                'price' => 0,
                'is_published' => false,
            ]);
            $reviews = app(ContentReviewService::class);

            foreach (self::OUTLINE as $m => [$moduleEn, $moduleAr, $lessons]) {
                $module = $course->modules()->create(['title_en' => $moduleEn, 'title_ar' => $moduleAr, 'sort' => $m + 1]);
                foreach ($lessons as $l => [$key, $en, $ar]) {
                    $lesson = $module->lessons()->create(['title_en' => $en, 'title_ar' => $ar, 'sort' => $l + 1]);
                    $lesson->quiz()->create(['title_en' => "Test: {$en}", 'title_ar' => "اختبار: {$ar}", 'is_published' => false]);
                    $reviews->create([
                        'area' => ContentArea::Tajweed->value,
                        'app' => 'quran',
                        'title_en' => $en,
                        'title_ar' => $ar,
                        'body' => ['en' => '', 'ar' => ''],
                        'source_locator' => "tajweed-course:{$key}:lesson:{$lesson->id}",
                        'audience' => 'all',
                        'depicts' => 'none',
                    ], $author);
                }
            }

            return $course;
        });
    }

    /**
     * Outline for the learner screens: each lesson with its review state, and its text and reviewers once published.
     *
     * @return array{available: bool, title: ?string, modules: list<array{title: string, lessons: list<array{key: string, id: int, title: string, status: string, body: ?string, reviewers: list<string>}>}>}
     */
    public function outline(bool $showPublished): array
    {
        $course = Course::query()->where('slug', self::SLUG)->with('modules.lessons')->first();
        if ($course === null) {
            return ['available' => false, 'title' => null, 'modules' => []];
        }
        $items = ContentItem::query()->where('area', ContentArea::Tajweed)->where('source_locator', 'like', 'tajweed-course:%')->get()
            ->keyBy(fn (ContentItem $i): int => (int) substr((string) strrchr((string) $i->source_locator, ':'), 1));
        $ar = app()->getLocale() === 'ar';

        return [
            'available' => true,
            'title' => $ar ? $course->title_ar : $course->title_en,
            'modules' => $course->modules->sortBy('sort')->values()->map(fn ($module): array => [
                'title' => $ar ? $module->title_ar : $module->title_en,
                'lessons' => $module->lessons->sortBy('sort')->values()->map(function (Lesson $lesson) use ($items, $ar, $showPublished): array {
                    $item = $items->get($lesson->id);
                    $published = $showPublished && $item?->status === ContentStatus::Published;

                    return [
                        'key' => $item ? explode(':', (string) $item->source_locator)[1] : '',
                        'id' => $lesson->id,
                        'title' => $ar ? $lesson->title_ar : $lesson->title_en,
                        'status' => $published ? 'published' : 'in_review',
                        'body' => $published ? (string) (($ar ? ($item->body['ar'] ?? null) : null) ?: ($item->body['en'] ?? '')) : null,
                        'reviewers' => $published ? $item->currentApprovals()->with('scholar')->get()->map(fn (ContentApproval $a): string => (string) $a->scholar?->display_name)->filter()->values()->all() : [],
                    ];
                })->all(),
            ])->all(),
        ];
    }
}
