<?php

namespace App\Services;

use App\Models\ChildProfile;
use App\Models\FamilyChallenge;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Family challenges (F-082): a parent sets a weekly goal of family learning days. A day counts when the parent or any child
 * with active consent learned something. Cooperative only: no ranking, no other families, no contact between families.
 */
class FamilyChallengeService
{
    public const MAX_GOAL_DAYS = 7;

    /** Sets (or changes) this week's goal for the parent's family. */
    public function setGoal(User $guardian, int $goalDays): FamilyChallenge
    {
        if ($goalDays < 1 || $goalDays > self::MAX_GOAL_DAYS) {
            throw ValidationException::withMessages(['goal_days' => __('Choose between 1 and 7 days.')]);
        }

        [$monday, $sunday] = $this->week($guardian);

        $challenge = FamilyChallenge::query()->where('guardian_id', $guardian->id)->whereDate('starts_on', $monday->toDateString())->first()
            ?? new FamilyChallenge(['starts_on' => $monday->toDateString()]);
        $challenge->guardian_id = $guardian->id;
        $challenge->fill(['goal_days' => $goalDays, 'ends_on' => $sunday->toDateString()])->save();

        return $challenge;
    }

    /**
     * This week's challenge and its progress, or null when the parent has not set one.
     *
     * @return array{goal_days: int, done_days: int, reached: bool, starts_on: string, ends_on: string, days: list<array{date: string, done: bool}>}|null
     */
    public function current(User $guardian): ?array
    {
        [$monday, $sunday] = $this->week($guardian);
        $challenge = FamilyChallenge::query()->where('guardian_id', $guardian->id)->whereDate('starts_on', $monday->toDateString())->first();

        if ($challenge === null) {
            return null;
        }

        $active = $this->activeDays($guardian, $monday, $sunday);
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $monday->addDays($i)->toDateString();
            $days[] = ['date' => $date, 'done' => isset($active[$date])];
        }
        $done = count($active);

        return [
            'goal_days' => $challenge->goal_days,
            'done_days' => $done,
            'reached' => $done >= $challenge->goal_days,
            'starts_on' => $monday->toDateString(),
            'ends_on' => $sunday->toDateString(),
            'days' => $days,
        ];
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private function week(User $guardian): array
    {
        $monday = CarbonImmutable::now($guardian->timezone)->startOfWeek(CarbonImmutable::MONDAY);

        return [$monday, $monday->addDays(6)];
    }

    /**
     * Local dates in the week on which someone in the family learned. Children without active consent are left out.
     *
     * @return array<string, true>
     */
    private function activeDays(User $guardian, CarbonImmutable $monday, CarbonImmutable $sunday): array
    {
        $tz = $guardian->timezone;
        $appTz = config('app.timezone');
        $from = $monday->startOfDay()->setTimezone($appTz);
        $to = $sunday->endOfDay()->setTimezone($appTz);

        $childIds = $guardian->children()->get()->filter(fn (ChildProfile $child): bool => $child->hasActiveConsent())->pluck('id');

        $stamps = DB::table('child_progress_events')->whereIn('child_profile_id', $childIds)->whereBetween('occurred_at', [$from, $to])->pluck('occurred_at')
            ->merge(DB::table('point_events')->where('user_id', $guardian->id)->whereBetween('created_at', [$from, $to])->pluck('created_at'))
            ->merge(DB::table('lesson_progress')->join('enrollments', 'enrollments.id', '=', 'lesson_progress.enrollment_id')
                ->where('enrollments.user_id', $guardian->id)->whereBetween('lesson_progress.completed_at', [$from, $to])->pluck('lesson_progress.completed_at'));

        $days = [];
        foreach ($stamps as $stamp) {
            $days[CarbonImmutable::parse((string) $stamp, $appTz)->setTimezone($tz)->toDateString()] = true;
        }

        return $days;
    }
}
