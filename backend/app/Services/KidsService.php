<?php

namespace App\Services;

use App\Models\ChildProfile;
use App\Models\Enrollment;
use App\Models\KidReaderPosition;
use App\Models\QuranAyah;
use App\Models\QuranSurah;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kids mode (F-117 separate experience for children, F-010 kid reader). Child learner accounts get a simple home: the
 * next lesson as today's adventure, stars for finished lessons, and big tiles for the word game, saying phrases, the
 * letters (always there) and the kid reader. No chat, no leaderboard, no live classes, no external video, no social play (Team up stays
 * locked: it needs a grown-up's consent, which does not exist yet). Quran text only from the Tanzil import.
 */
class KidsService
{
    public function __construct(
        private LearningPathService $paths,
        private WordMatchGame $game,
        private Features $features,
        private AppProfile $profile,
    ) {}

    /**
     * @return array{name: string, stars: int, adventure: ?array{enrollment_id: int, lesson_id: int, title: string, course: string, stars: int, total: int, has_phrases: bool, has_game: bool}, reader: bool, qaida: bool, parent_gate: bool, child_id: ?int, add_course: bool}
     */
    public function home(User $child): array
    {
        $this->assertChild($child);

        $enrollments = $child->activeEnrollments()->with('course.track')->get()
            ->filter(fn (Enrollment $e): bool => $this->profile->showsCourse($e->course));
        $doneLessons = DB::table('lesson_progress')->whereIn('enrollment_id', $enrollments->pluck('id'))->whereNotNull('completed_at')->count();

        $adventure = null;
        foreach ($enrollments as $enrollment) {
            $path = $this->paths->forEnrollment($enrollment);
            $steps = collect($path['units'])->flatMap(fn (array $unit): array => $unit['steps']);
            $now = $steps->firstWhere('id', $path['current_lesson_id']);
            if ($now === null) {
                continue;
            }
            $lesson = $enrollment->course->lessons()->find($now['id']);
            $adventure = [
                'enrollment_id' => $enrollment->id,
                'lesson_id' => $now['id'],
                'title' => $now['title'],
                'course' => $enrollment->course->tr('title'),
                'stars' => $steps->where('state', 'complete')->count(),
                'total' => $steps->count(),
                'has_phrases' => (bool) ($now['has_phrases'] ?? false),
                'has_game' => $lesson !== null && $this->game->canPlay($child, $lesson),
            ];
            break;
        }

        // Opened by a parent (kids hand-over): the parent button leads back to the parent with their password, and with
        // no lesson waiting, "Add a course" goes through the same password to the parent's course picker.
        $profile = $this->features->enabled('kids_handover') ? ChildProfile::query()->where('learner_id', $child->id)->first() : null;

        return [
            'name' => explode(' ', trim($child->name))[0],
            'stars' => $doneLessons,
            'adventure' => $adventure,
            'reader' => $this->readerAvailable(),
            'qaida' => $this->features->enabled('qaida'),
            'parent_gate' => $profile !== null,
            'child_id' => $profile?->id,
            'add_course' => $profile !== null && app(ChildCourseService::class)->canAdd($profile),
        ];
    }

    /** The kid reader needs the Quran reader flag and the imported text. */
    public function readerAvailable(): bool
    {
        return $this->features->enabled('quran_reader') && Schema::hasTable('quran_ayat') && QuranAyah::query()->exists();
    }

    /**
     * One ayah for the kid reader. Without a surah and ayah it opens where the child left off (or at 1:1).
     *
     * @return array{surah: int, ayah: int, ayah_count: int, text: string, surah_name: ?string, surah_name_ar: ?string, credit: string, ayat_read: int, has_previous: bool, has_next: bool, audio_url: ?string, audio_credit: ?string}
     */
    public function ayah(User $child, ?int $surah = null, ?int $ayah = null): array
    {
        $this->assertChild($child);
        $position = KidReaderPosition::query()->where('user_id', $child->id)->first();
        $surah ??= $position?->surah ?? 1;
        $ayah ??= $position?->ayah ?? 1;

        $meta = QuranSurah::query()->where('surah', $surah)->first();
        $text = QuranAyah::query()->where('surah', $surah)->where('ayah', $ayah)->first();
        abort_if($text === null, 404);
        $count = $meta?->ayah_count ?? (int) QuranAyah::query()->where('surah', $surah)->max('ayah');
        // F-008: recitation only from a board-approved, licensed reciter edition (none: no audio, the reason is shown).
        $recitation = app(QuranStudyService::class)->recitation($surah, $ayah, $ayah, null, 1);

        return [
            'surah' => $surah,
            'ayah' => $ayah,
            'ayah_count' => $count,
            'text' => $text->text,
            'surah_name' => $meta?->name_transliteration ?? $meta?->name_en,
            'surah_name_ar' => $meta?->name_ar,
            'credit' => (string) config('quran.credit_line'),
            'ayat_read' => $position?->ayat_read ?? 0,
            'has_previous' => $ayah > 1,
            'has_next' => $ayah < $count,
            'audio_url' => $recitation['files'][0]['url'] ?? null,
            'audio_credit' => $recitation['reciter'] ? trim($recitation['reciter']['name'].' · '.($recitation['reciter']['source']['attribution'] ?? ''), ' ·') : null,
        ];
    }

    /** Save the child's place. Moving on to the next ayah counts one more ayah read (a star in the reader). */
    public function savePosition(User $child, int $surah, int $ayah): KidReaderPosition
    {
        $this->assertChild($child);
        abort_unless(QuranAyah::query()->where('surah', $surah)->where('ayah', $ayah)->exists(), 422, __('That verse does not exist.'));

        $position = KidReaderPosition::query()->firstOrNew(['user_id' => $child->id]);
        // The reader opens at 1:1 before any place is saved. Next verse, or the first verse of the next surah, counts.
        $fromSurah = $position->exists ? $position->surah : 1;
        $fromAyah = $position->exists ? $position->ayah : 1;
        $movedOn = ($surah === $fromSurah && $ayah === $fromAyah + 1) || ($surah === $fromSurah + 1 && $ayah === 1);
        $position->fill(['surah' => $surah, 'ayah' => $ayah, 'ayat_read' => ($position->ayat_read ?? 0) + ($movedOn ? 1 : 0)])->save();

        return $position;
    }

    private function assertChild(User $user): void
    {
        if (! $user->isMinor()) {
            throw new AuthorizationException(__('Kids mode is for child accounts.'));
        }
    }
}
