<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Dialect;
use App\Models\PhraseVariant;
use Illuminate\Database\Seeder;

/**
 * DEMO content only (not Quran): sample phrases on the first lesson of Business Arabic Foundations.
 * Always saved as drafts with no reviewer, so nothing is visible to learners until a reviewer
 * publishes it in the admin. Idempotent. Run separately: php artisan db:seed --class=PhraseDemoSeeder
 */
class PhraseDemoSeeder extends Seeder
{
    public function run(): void
    {
        $lesson = Course::where('slug', 'business-arabic-foundations')->first()?->lessons()->first();

        if ($lesson === null) {
            $this->command?->warn('Business Arabic Foundations course not found; run DemoSeeder first.');

            return;
        }

        $phrase = $lesson->phrases()->updateOrCreate(['meaning_en' => 'How much is this?'], [
            'sort' => 1,
            'tip_en' => 'In Gulf Arabic you can use كم alone for the price.',
        ]);

        $variants = [
            'gulf' => ['بكم هذا؟', 'bikam haatha?'],
            'egyptian' => ['بكام ده؟', null],
            'levantine' => ['بقديش هاد؟', null],
        ];

        foreach ($variants as $code => [$textAr, $transliteration]) {
            $dialect = Dialect::where('code', $code)->first();

            if ($dialect === null) {
                continue;
            }

            $variant = $phrase->variants()->firstOrNew(['dialect_id' => $dialect->id]);

            if ($variant->exists && $variant->status !== PhraseVariant::DRAFT) {
                continue;
            }

            $variant->fill(['text_ar' => $textAr, 'transliteration' => $transliteration, 'status' => PhraseVariant::DRAFT])->save();

            if ($code === 'gulf') {
                $variant->words()->updateOrCreate(['position' => 1], ['text_ar' => 'بكم', 'gloss_en' => 'how much']);
                $variant->words()->updateOrCreate(['position' => 2], ['text_ar' => 'هذا', 'gloss_en' => 'this (masculine)']);
            }
        }
    }
}
