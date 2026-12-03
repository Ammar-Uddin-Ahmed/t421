<?php

namespace Database\Factories;

use App\Models\PhraseVariant;
use App\Models\PhraseWord;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PhraseWord> */
class PhraseWordFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'phrase_variant_id' => PhraseVariant::factory(),
            'position' => 1,
            'text_ar' => null,
            'gloss_en' => fake()->word(),
            'gloss_ar' => null,
        ];
    }
}
