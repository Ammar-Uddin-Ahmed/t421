<?php

namespace App\Filament\Tutor;

use App\Models\Cohort;
use App\Models\LiveSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Restricts tutor-panel queries to the signed-in tutor's own cohorts. Admins see everything.
 */
class TutorScope
{
    public static function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    public static function seesEverything(): bool
    {
        return static::user()->isAdmin();
    }

    /**
     * @param  Builder<Cohort>  $query
     * @return Builder<Cohort>
     */
    public static function cohorts(Builder $query): Builder
    {
        return static::seesEverything() ? $query : $query->where('tutor_id', static::user()->id);
    }

    /**
     * @param  Builder<LiveSession>  $query
     * @return Builder<LiveSession>
     */
    public static function liveSessions(Builder $query): Builder
    {
        if (static::seesEverything()) {
            return $query;
        }

        $userId = static::user()->id;

        return $query->where(fn (Builder $inner) => $inner
            ->where('tutor_id', $userId)
            ->orWhereHas('cohort', fn (Builder $cohort) => $cohort->where('tutor_id', $userId)));
    }

    /** @return Builder<Cohort> */
    public static function cohortQuery(): Builder
    {
        return static::cohorts(Cohort::query());
    }
}
