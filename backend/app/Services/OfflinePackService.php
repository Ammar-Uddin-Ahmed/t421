<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonPhrase;
use App\Models\OfflineEvent;
use App\Models\PhraseVariant;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Offline packs (F-096, design note file 23). One pack per active course: lesson text and reviewed phrases, as on the
 * lesson screen (a lesson locked by the lesson gate keeps its content back). Versioned by a hash of its content, so the
 * phone knows when to update. Not in packs: video (too large for the phone's pack store), audio, translations, tafsir and
 * Quran recitation (licences must allow offline copies in writing first, file 23 section 7), quiz answers (graded on the
 * server). Progress made offline comes back as events with a client id and goes through the same rules as online.
 */
class OfflinePackService
{
    /** Largest pack the apps store, in bytes (the phone keeps packs as text). */
    public const MAX_PACK_BYTES = 1_000_000;

    /** Events accepted in one sync call. */
    public const MAX_EVENTS = 100;

    public function __construct(private LessonGate $gate, private LessonCompletion $completion, private AppProfile $profile) {}

    /**
     * The packs this learner can download in this app.
     *
     * @return list<array{enrollment_id: int, course: string, lessons: int, version: string, size_bytes: int}>
     */
    public function available(User $user): array
    {
        return $this->enrollments($user)
            ->map(function (Enrollment $enrollment) use ($user): array {
                $pack = $this->pack($user, $enrollment);

                return [
                    'enrollment_id' => $enrollment->id,
                    'course' => $pack['course'],
                    'lessons' => count($pack['lessons']),
                    'version' => $pack['version'],
                    'size_bytes' => $pack['size_bytes'],
                ];
            })
            ->values()
            ->all();
    }

    /**
     * One course pack.
     *
     * @return array{enrollment_id: int, course: string, version: string, size_bytes: int, built_at: string, lessons: list<array<string, mixed>>}
     */
    public function pack(User $user, Enrollment $enrollment): array
    {
        abort_unless($enrollment->user_id === $user->id && $enrollment->isActive(), 404);
        $enrollment->loadMissing('course.modules.lessons');
        $states = $this->gate->states($enrollment);
        $done = $enrollment->completedLessons()->pluck('lessons.id')->all();
        $lessonIds = $enrollment->course->modules->flatMap->lessons->pluck('id');
        $phrases = $this->phrases($user, $lessonIds->all());

        $lessons = $enrollment->course->modules->flatMap(fn ($module) => $module->lessons->map(fn (Lesson $lesson): array => [
            'id' => $lesson->id,
            'module' => $module->tr('title'),
            'title' => $lesson->tr('title'),
            'content' => $states[$lesson->id]['locked'] ? null : $lesson->tr('content'),
            'locked' => $states[$lesson->id]['locked'],
            'quiz_required' => $states[$lesson->id]['quiz_pending'],
            'completed' => in_array($lesson->id, $done, true),
            'duration_minutes' => $lesson->duration_minutes,
            'phrases' => $states[$lesson->id]['locked'] ? [] : ($phrases[$lesson->id] ?? []),
        ]))->values()->all();

        $course = $enrollment->course->tr('title');
        $body = ['enrollment_id' => $enrollment->id, 'course' => $course, 'lessons' => $lessons];
        $json = json_encode($body, JSON_UNESCAPED_UNICODE);

        return [
            ...$body,
            'version' => substr(hash('sha256', $json), 0, 16),
            'size_bytes' => strlen($json),
            'built_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Apply events recorded offline, oldest first. Each event is applied once (client id); the result of every event is
     * returned so the phone can drop the ones that were applied and show the ones that were not.
     *
     * @param  list<array{id: string, type: string, enrollment_id?: int, lesson_id?: int, occurred_at?: string}>  $events
     * @return list<array{id: string, result: string, message: ?string}>
     */
    public function sync(User $user, array $events): array
    {
        usort($events, fn (array $a, array $b): int => strcmp((string) ($a['occurred_at'] ?? ''), (string) ($b['occurred_at'] ?? '')));

        return array_map(fn (array $event): array => $this->applyOnce($user, $event), $events);
    }

    /** @return array{id: string, result: string, message: ?string} */
    private function applyOnce(User $user, array $event): array
    {
        $existing = OfflineEvent::query()->where('user_id', $user->id)->where('client_id', $event['id'])->first();
        if ($existing) {
            return ['id' => $event['id'], 'result' => $existing->result, 'message' => $existing->message];
        }

        [$result, $message] = $this->apply($user, $event);
        $occurredAt = isset($event['occurred_at']) ? Carbon::parse($event['occurred_at']) : now();

        DB::transaction(fn () => OfflineEvent::query()->create([
            'user_id' => $user->id, 'client_id' => $event['id'], 'type' => $event['type'],
            'payload' => array_intersect_key($event, array_flip(['enrollment_id', 'lesson_id'])),
            'occurred_at' => $occurredAt->isFuture() ? now() : $occurredAt, 'result' => $result, 'message' => $message,
        ]));

        return ['id' => $event['id'], 'result' => $result, 'message' => $message];
    }

    /** @return array{0: string, 1: ?string} */
    private function apply(User $user, array $event): array
    {
        if ($event['type'] !== 'lesson_complete') {
            return ['rejected', __('This kind of event is not supported.')];
        }
        $enrollment = Enrollment::query()->find($event['enrollment_id'] ?? 0);
        $lesson = Lesson::query()->with('module')->find($event['lesson_id'] ?? 0);
        if (! $enrollment || ! $lesson || $enrollment->user_id !== $user->id || ! $enrollment->isActive() || $lesson->module->course_id !== $enrollment->course_id) {
            return ['rejected', __('This lesson is not in your courses.')];
        }

        $done = $this->completion->complete($user, $enrollment, $lesson);

        return $done['ok'] ? ['applied', null] : ['blocked', LessonCompletion::blockMessage($done['block'])];
    }

    /** @return Collection<int, Enrollment> */
    private function enrollments(User $user)
    {
        return $user->activeEnrollments()->with('course.track')->get()
            ->filter(fn (Enrollment $e): bool => $this->profile->shows($e->course->track));
    }

    /**
     * Reviewed phrases per lesson: the learner's accent where there is one, otherwise the first published variant.
     *
     * @param  list<int>  $lessonIds
     * @return array<int, list<array{id: int, text_ar: string, transliteration: ?string, meaning: string}>>
     */
    private function phrases(User $user, array $lessonIds): array
    {
        $dialectId = $user->studentProfile?->dialect_id;

        return LessonPhrase::query()->whereIn('lesson_id', $lessonIds)->orderBy('sort')
            ->with(['variants' => fn ($q) => $q->published()])
            ->get()
            ->map(function (LessonPhrase $phrase) use ($dialectId): ?array {
                /** @var ?PhraseVariant $variant */
                $variant = $phrase->variants->firstWhere('dialect_id', $dialectId) ?? $phrase->variants->first();

                return $variant ? ['lesson_id' => $phrase->lesson_id, 'id' => $phrase->id, 'text_ar' => $variant->text_ar, 'transliteration' => $variant->transliteration, 'meaning' => (string) $phrase->tr('meaning')] : null;
            })
            ->filter()
            ->groupBy('lesson_id')
            ->map(fn ($group) => $group->map(fn (array $p): array => array_diff_key($p, ['lesson_id' => true]))->values()->all())
            ->all();
    }
}
