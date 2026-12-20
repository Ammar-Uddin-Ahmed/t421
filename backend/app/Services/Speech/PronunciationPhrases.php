<?php

namespace App\Services\Speech;

use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\PhraseVariant;
use App\Models\User;
use App\Services\AppProfile;
use App\Services\PhraseService;
use App\Support\ArabicText;
use Illuminate\Support\Facades\Storage;

/**
 * Phrases a learner can practise saying (F-036, F-020): the published, reviewed phrases of the lessons in their active
 * courses on this site, one accent each (the learner's accent first). Never drafts.
 */
class PronunciationPhrases
{
    public const LIMIT = 60;

    public function __construct(private PhraseService $phrases, private AppProfile $profile) {}

    /** @return list<array{variant_id: int, lesson: string, meaning: string, text_ar: string, transliteration: ?string, audio_url: ?string, accent: string}> */
    public function forUser(User $user): array
    {
        $courseIds = $user->activeEnrollments()->with('course.track')->get()
            ->filter(fn (Enrollment $e): bool => $e->course !== null && $this->profile->shows($e->course->track))
            ->pluck('course_id');

        $lessons = Lesson::query()
            ->whereHas('module', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->whereHas('phrases')
            ->orderBy('id')
            ->limit(20)
            ->get();

        $out = [];
        foreach ($lessons as $lesson) {
            foreach ($this->phrases->forLesson($lesson, null, $user) as $variant) {
                $out[] = $this->present($variant, $lesson, $user);
                if (count($out) >= self::LIMIT) {
                    return $out;
                }
            }
        }

        return $out;
    }

    /** @return array{variant_id: int, lesson: string, meaning: string, text_ar: string, transliteration: ?string, audio_url: ?string, accent: string} */
    private function present(PhraseVariant $variant, Lesson $lesson, User $user): array
    {
        $disk = Storage::disk('local');
        $audio = filled($variant->audio_path) && $disk->exists($variant->audio_path)
            ? $disk->temporaryUrl($variant->audio_path, now()->addMinutes(15))
            : null;

        return [
            'variant_id' => $variant->id,
            'lesson' => (string) $lesson->tr('title'),
            'meaning' => (string) $variant->phrase->tr('meaning'),
            'text_ar' => (string) ArabicText::forReader($variant->text_ar, $user),
            'transliteration' => ArabicText::transliterationFor($variant->transliteration, $user),
            'audio_url' => $audio,
            'accent' => $variant->dialect->code,
        ];
    }
}
