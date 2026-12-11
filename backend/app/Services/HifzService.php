<?php

namespace App\Services;

use App\Models\ChildProfile;
use App\Models\HifzAttempt;
use App\Models\HifzSurah;
use App\Models\QuranAyah;
use App\Models\QuranSurah;
use App\Models\User;
use App\Support\Sm2Schedule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Memorisation tracker and test modes (F-019, F-021) for a learner account or a guardian-managed child profile.
 * A surah joins the tracker when the learner marks how far they have memorised it; revisions and test results are
 * self-graded (again, hard, good, easy) and schedule the next revision with the same SM-2 step as the F-040 review queue.
 * Strength is the expected recall now: 90% on the due day, falling after it. Recitation checking by voice is not here.
 */
class HifzService
{
    public const MODES = ['hidden', 'random_start', 'review'];

    /**
     * @return array{surahs: list<array<string, mixed>>, totals: array{surahs: int, ayat: int, due: int, average_strength: ?int}}
     */
    public function summary(User|ChildProfile $learner): array
    {
        $rows = $this->rows($learner)->orderBy('surah')->get();
        $meta = QuranSurah::query()->whereIn('surah', $rows->pluck('surah'))->get()->keyBy('surah');
        $weak = $this->weakAyat($learner);
        $today = $this->today($learner);

        $surahs = $rows->map(function (HifzSurah $row) use ($meta, $weak, $today): array {
            $m = $meta->get($row->surah);

            return [
                'surah' => $row->surah,
                'name_ar' => $m?->name_ar,
                'name' => $m?->name_transliteration ?? $m?->name_en,
                'ayah_count' => (int) ($m?->ayah_count ?? $row->memorised_to),
                'memorised_to' => $row->memorised_to,
                'strength' => $this->strength($row),
                'due_on' => $row->due_on->toDateString(),
                'is_due' => $row->due_on->toDateString() <= $today->toDateString(),
                'last_reviewed_at' => $row->last_reviewed_at?->toIso8601String(),
                'weak_ayat' => $weak[$row->surah] ?? [],
            ];
        })->all();

        $strengths = array_column($surahs, 'strength');

        return [
            'surahs' => $surahs,
            'totals' => [
                'surahs' => count($surahs),
                'ayat' => (int) $rows->sum('memorised_to'),
                'due' => count(array_filter($surahs, fn (array $s): bool => $s['is_due'])),
                'average_strength' => $strengths === [] ? null : (int) round(array_sum($strengths) / count($strengths)),
            ],
        ];
    }

    /** Sets how far (from ayah 1) a surah is memorised; 0 removes it from the tracker. */
    public function setMemorised(User|ChildProfile $learner, int $surah, int $memorisedTo): ?HifzSurah
    {
        $count = (int) QuranSurah::query()->where('surah', $surah)->value('ayah_count');
        if ($count === 0) {
            throw ValidationException::withMessages(['surah' => __('quran_study.no_such_surah')]);
        }
        if ($memorisedTo < 0 || $memorisedTo > $count) {
            throw ValidationException::withMessages(['memorised_to' => __('quran_study.memorised_range', ['max' => $count])]);
        }

        $row = $this->rows($learner)->where('surah', $surah)->first();
        if ($memorisedTo === 0) {
            $row?->delete();

            return null;
        }

        if ($row === null) {
            $row = new HifzSurah(['surah' => $surah, 'due_on' => $this->today($learner)->addDay()->toDateString(), 'last_reviewed_at' => now()]);
            $row->forceFill($this->owner($learner));
        }
        $row->memorised_to = $memorisedTo;
        $row->save();

        return $row;
    }

    /**
     * Self-graded revision or test result; schedules the next revision of the surah.
     *
     * @return array{surah: int, strength: int, due_on: string, stars: int}
     */
    public function record(User|ChildProfile $learner, string $mode, int $surah, ?int $ayah, string $grade): array
    {
        if (! in_array($mode, self::MODES, true)) {
            throw ValidationException::withMessages(['mode' => __('quran_study.bad_mode')]);
        }
        if (! array_key_exists($grade, Sm2Schedule::GRADES)) {
            throw ValidationException::withMessages(['grade' => __('Choose again, hard, good or easy.')]);
        }
        $row = $this->rows($learner)->where('surah', $surah)->first();
        if ($row === null) {
            throw ValidationException::withMessages(['surah' => __('quran_study.not_tracked')]);
        }
        if ($ayah !== null && ($ayah < 1 || $ayah > $row->memorised_to)) {
            throw ValidationException::withMessages(['ayah' => __('quran_study.memorised_range', ['max' => $row->memorised_to])]);
        }

        $attempt = new HifzAttempt(['mode' => $mode, 'surah' => $surah, 'ayah' => $ayah, 'grade' => $grade]);
        $attempt->forceFill($this->owner($learner))->save();

        $next = Sm2Schedule::next($row->ease, $row->interval_days, $row->repetitions, $row->lapses, $grade);
        $row->forceFill([...$next, 'due_on' => $this->today($learner)->addDays($next['interval_days'])->toDateString(), 'last_reviewed_at' => now()])->save();

        return [
            'surah' => $surah,
            'strength' => $this->strength($row),
            'due_on' => $row->due_on->toDateString(),
            // Kid version: stars for trying, never a fail.
            'stars' => match ($grade) {
                'again' => 1,
                'hard' => 2,
                default => 3,
            },
        ];
    }

    /**
     * A test item over the memorised part of a surah. hidden: the previous ayah is the prompt and the target ayah is
     * hidden until revealed. random_start: a random memorised ayah is shown and the learner carries on from it.
     *
     * @return array{mode: string, surah: int, ayah: int, prompt: ?string, prompt_ayah: ?int, answer: list<array{ayah: int, text: string}>}
     */
    public function test(User|ChildProfile $learner, string $mode, ?int $surah = null): array
    {
        if (! in_array($mode, ['hidden', 'random_start'], true)) {
            throw ValidationException::withMessages(['mode' => __('quran_study.bad_mode')]);
        }
        $rows = $this->rows($learner);
        $row = $surah !== null ? (clone $rows)->where('surah', $surah)->first() : (clone $rows)->orderBy('due_on')->first();
        if ($row === null) {
            throw ValidationException::withMessages(['surah' => __('quran_study.not_tracked')]);
        }

        $window = (int) config('quran_study.hifz.test_window');
        if ($mode === 'hidden') {
            $target = random_int(1, $row->memorised_to);
            $prompt = $target > 1 ? QuranAyah::query()->where('surah', $row->surah)->where('ayah', $target - 1)->value('text') : null;
            $answer = QuranAyah::query()->where('surah', $row->surah)->where('ayah', $target)->get(['ayah', 'text']);

            return ['mode' => $mode, 'surah' => $row->surah, 'ayah' => $target, 'prompt' => $prompt, 'prompt_ayah' => $target > 1 ? $target - 1 : null, 'answer' => $answer->map(fn ($a): array => ['ayah' => $a->ayah, 'text' => $a->text])->all()];
        }

        $start = random_int(1, $row->memorised_to);
        $prompt = QuranAyah::query()->where('surah', $row->surah)->where('ayah', $start)->value('text');
        $answer = QuranAyah::query()->where('surah', $row->surah)->whereBetween('ayah', [$start + 1, min($row->memorised_to, $start + $window)])->orderBy('ayah')->get(['ayah', 'text']);

        return ['mode' => $mode, 'surah' => $row->surah, 'ayah' => $start, 'prompt' => $prompt, 'prompt_ayah' => $start, 'answer' => $answer->map(fn ($a): array => ['ayah' => $a->ayah, 'text' => $a->text])->all()];
    }

    public function strength(HifzSurah $row): int
    {
        $elapsed = $row->last_reviewed_at ? $row->last_reviewed_at->diffInSeconds(now()) / 86400 : $row->interval_days;

        return Sm2Schedule::strength($elapsed, $row->interval_days, (float) config('quran_study.hifz.recall_at_due'));
    }

    /** @return Builder<HifzSurah> */
    private function rows(User|ChildProfile $learner): Builder
    {
        return HifzSurah::query()->where($this->owner($learner));
    }

    /** Ayat whose most recent result was "again", per surah. @return array<int, list<int>> */
    private function weakAyat(User|ChildProfile $learner): array
    {
        $latest = [];
        foreach (HifzAttempt::query()->where($this->owner($learner))->whereNotNull('ayah')->orderBy('id')->get(['surah', 'ayah', 'grade']) as $a) {
            $latest[$a->surah][$a->ayah] = $a->grade;
        }
        $weak = [];
        foreach ($latest as $surah => $ayat) {
            $weak[$surah] = array_keys(array_filter($ayat, fn (string $g): bool => $g === 'again'));
            sort($weak[$surah]);
        }

        return $weak;
    }

    /** @return array{user_id: ?int, child_profile_id: ?int} */
    private function owner(User|ChildProfile $learner): array
    {
        return $learner instanceof User
            ? ['user_id' => $learner->id, 'child_profile_id' => null]
            : ['user_id' => null, 'child_profile_id' => $learner->id];
    }

    private function today(User|ChildProfile $learner): CarbonImmutable
    {
        $tz = $learner instanceof User ? $learner->timezone : $learner->guardian?->timezone;

        return CarbonImmutable::now($tz ?: config('app.timezone'))->startOfDay();
    }
}
