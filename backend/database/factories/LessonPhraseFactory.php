<?php

namespace Database\Factories;

use App\Models\LessonPhrase;
use Illuminate\Database\Eloquent\Factories\Factory;

/** Pass lesson_id explicitly: lessons have no factory.
 *
 * @extends Factory<LessonPhrase>
 */
class LessonPhraseFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'sort' => 0,
            'meaning_en' => fake()->sentence(3),
            'meaning_ar' => null,
            'tip_en' => null,
            'tip_ar' => null,
        ];
    }
}
