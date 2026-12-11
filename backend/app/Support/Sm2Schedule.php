<?php

namespace App\Support;

/**
 * The SM-2 step used by the F-040 review queue (App\Services\ReviewService), as a pure function so other queues (the
 * memorisation tracker, F-021) schedule the same way. Grades are the review grades: again, hard, good, easy.
 */
final class Sm2Schedule
{
    public const GRADES = ['again' => 1, 'hard' => 3, 'good' => 4, 'easy' => 5];

    /**
     * @return array{ease: float, interval_days: int, repetitions: int, lapses: int}
     */
    public static function next(float $ease, int $intervalDays, int $repetitions, int $lapses, string $grade): array
    {
        $q = self::GRADES[$grade];
        $ease = max(1.3, round($ease + 0.1 - (5 - $q) * (0.08 + (5 - $q) * 0.02), 2));

        if ($q < 3) {
            return ['ease' => $ease, 'interval_days' => 1, 'repetitions' => 0, 'lapses' => $lapses + 1];
        }

        $repetitions++;
        $interval = match (true) {
            $repetitions === 1 => $grade === 'easy' ? 3 : 1,
            $repetitions === 2 => $grade === 'easy' ? 6 : 3,
            default => (int) round(max(1, $intervalDays) * ($grade === 'hard' ? 1.2 : $ease) * ($grade === 'easy' ? 1.3 : 1)),
        };

        return ['ease' => $ease, 'interval_days' => min(365, max(1, $interval)), 'repetitions' => $repetitions, 'lapses' => $lapses];
    }

    /** Expected recall (0-100) after $elapsedDays for an item on an $intervalDays interval: 90% on the due day. */
    public static function strength(float $elapsedDays, int $intervalDays, float $recallAtDue = 0.9): int
    {
        return (int) round(100 * $recallAtDue ** (max(0.0, $elapsedDays) / max(1, $intervalDays)));
    }
}
