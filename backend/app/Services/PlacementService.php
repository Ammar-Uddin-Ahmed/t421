<?php

namespace App\Services;

use App\Enums\CefrLevel;
use App\Models\Course;
use App\Models\PlacementQuestion;
use App\Models\PlacementResult;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Placement test (F-034): up to three published questions per CEFR level. The learner is placed at the highest level they
 * pass (two thirds right) without failing a lower one, and shown published Lisan Pro courses at that level (F-035).
 */
class PlacementService
{
    public const PER_LEVEL = 3;

    public const PASS_RATIO = 2 / 3;

    /** Enough questions to place someone: at least one level with questions. */
    public function isAvailable(): bool
    {
        return PlacementQuestion::query()->published()->exists();
    }

    /** @return Collection<int, PlacementQuestion> in level order */
    public function questions(): Collection
    {
        return PlacementQuestion::query()->published()->orderBy('sort')->orderBy('id')->get()
            ->groupBy(fn (PlacementQuestion $q): string => $q->cefr_level->value)
            ->sortBy(fn ($group, string $level): int => CefrLevel::from($level)->rank())
            ->flatMap(fn (Collection $group) => $group->take(self::PER_LEVEL))
            ->values();
    }

    /**
     * Questions as the learner sees them: no answers.
     *
     * @return list<array{id: int, level: string, prompt: string, options: list<string>}>
     */
    public function paper(): array
    {
        $locale = app()->getLocale();

        return $this->questions()->map(fn (PlacementQuestion $q): array => [
            'id' => $q->id,
            'level' => $q->cefr_level->value,
            'prompt' => $q->tr('prompt'),
            'options' => array_map(fn (array $o): string => (string) ($o[$locale] ?? $o['en']), $q->options),
        ])->all();
    }

    /**
     * @param  array<int|string, int|string|null>  $answers  question id => option index
     */
    public function grade(User $user, array $answers): PlacementResult
    {
        $questions = $this->questions();
        if ($questions->isEmpty()) {
            throw ValidationException::withMessages(['answers' => __('The placement test is not available yet.')]);
        }

        $perLevel = [];
        foreach ($questions as $q) {
            $level = $q->cefr_level->value;
            $perLevel[$level] ??= ['correct' => 0, 'total' => 0];
            $perLevel[$level]['total']++;
            $given = $answers[$q->id] ?? null;
            if ($given !== null && $given !== '' && (int) $given === $q->correct_index) {
                $perLevel[$level]['correct']++;
            }
        }

        $placed = CefrLevel::A1;
        foreach (CefrLevel::cases() as $level) {
            $row = $perLevel[$level->value] ?? null;
            if ($row === null) {
                continue;
            }
            if ($row['correct'] / $row['total'] < self::PASS_RATIO) {
                break;
            }
            $placed = $level;
        }

        return PlacementResult::query()->create([
            'user_id' => $user->id,
            'correct' => array_sum(array_column($perLevel, 'correct')),
            'total' => $questions->count(),
            'recommended_level' => $placed,
            'per_level' => $perLevel,
            'taken_at' => now(),
        ]);
    }

    /** @return Collection<int, Course> published Lisan Pro courses at the level */
    public function coursesFor(CefrLevel $level): Collection
    {
        return Course::query()->where('is_published', true)->where('cefr_level', $level->value)
            ->whereHas('track', fn ($q) => $q->where('code', 'pro'))->orderBy('id')->get();
    }

    public function latest(User $user): ?PlacementResult
    {
        return PlacementResult::query()->where('user_id', $user->id)->latest('taken_at')->first();
    }
}
