<?php

namespace Database\Factories;

use App\Models\Dialect;
use App\Models\LessonPhrase;
use App\Models\PhraseVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Arabic text is not generated: tests pass the strings they own.
 *
 * @extends Factory<PhraseVariant>
 */
class PhraseVariantFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'lesson_phrase_id' => LessonPhrase::factory(),
            'dialect_id' => fn () => Dialect::query()->value('id') ?? Dialect::create([
                'code' => fake()->unique()->lexify('dialect-????'), 'name_en' => 'Test', 'name_ar' => 'تجربة', 'is_active' => true,
            ])->id,
            'text_ar' => 'نص',
            'transliteration' => fake()->word(),
            'audio_path' => null,
            'status' => PhraseVariant::DRAFT,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['status' => PhraseVariant::DRAFT]);
    }

    public function inReview(): static
    {
        return $this->state(fn (): array => ['status' => PhraseVariant::IN_REVIEW]);
    }

    /** Published by an active admin (created on demand) with a credential. */
    public function published(?User $reviewer = null): static
    {
        return $this->state(fn (): array => [
            'status' => PhraseVariant::PUBLISHED,
            'reviewed_by' => ($reviewer ?? User::factory()->admin()->create(['name' => 'Layla Karim']))->id,
            'reviewed_at' => now(),
            'reviewer_credential_en' => 'native speaker',
            'reviewer_credential_ar' => 'متحدث أصلي',
        ]);
    }
}
