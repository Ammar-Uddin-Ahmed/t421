<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\LessonPhrase;
use App\Models\PhraseVariant;
use App\Models\User;
use App\Support\ArabicText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/** F-044 transliteration aid and F-045 tashkeel: shown by default; each learner can hide either, on web and in the apps. */
class ReadingAidsTest extends TestCase
{
    use CreatesCatalog;
    use RefreshDatabase;

    public function test_tashkeel_is_stripped_without_touching_the_letters(): void
    {
        $this->assertSame('صباح الخير', ArabicText::stripTashkeel('صَبَاحُ الْخَيْرِ'));
        $this->assertTrue(ArabicText::hasTashkeel('شُكْرًا'));
        $this->assertFalse(ArabicText::hasTashkeel('شكرا'));
    }

    public function test_a_learner_hides_transliteration_and_vowel_marks_in_the_app_and_on_the_website(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();
        $enrollment = Enrollment::create([
            'user_id' => $learner->id, 'course_id' => $cohort->course_id, 'cohort_id' => $cohort->id,
            'status' => EnrollmentStatus::Active, 'enrolled_at' => now(),
        ]);
        $lesson = $cohort->course->lessons()->orderBy('sort')->first();
        $phrase = LessonPhrase::factory()->create(['lesson_id' => $lesson->id, 'meaning_en' => 'Good morning']);
        PhraseVariant::factory()->published()->create(['lesson_phrase_id' => $phrase->id, 'text_ar' => 'صَبَاحُ الْخَيْرِ', 'transliteration' => 'sabah al-khayr']);

        $this->actingAs($learner)->getJson(route('api.v1.phrases.index', $lesson))->assertOk()
            ->assertJsonPath('data.phrases.0.text_ar', 'صَبَاحُ الْخَيْرِ')
            ->assertJsonPath('data.phrases.0.transliteration', 'sabah al-khayr');

        $this->actingAs($learner)->patchJson(route('api.v1.me.settings'), ['show_transliteration' => false, 'show_tashkeel' => false])->assertOk()
            ->assertJsonPath('data.profile.show_transliteration', false)->assertJsonPath('data.profile.show_tashkeel', false);

        $this->actingAs($learner->fresh())->getJson(route('api.v1.phrases.index', $lesson))->assertOk()
            ->assertJsonPath('data.phrases.0.text_ar', 'صباح الخير')
            ->assertJsonPath('data.phrases.0.transliteration', null);

        $this->actingAs($learner->fresh())->get(route('learn.lesson', [$enrollment, $lesson]))->assertOk()
            ->assertSee('صباح الخير')->assertDontSee('صَبَاحُ')->assertDontSee('sabah al-khayr');
    }

    public function test_the_account_page_saves_both_settings(): void
    {
        $learner = User::factory()->student()->create();
        $learner->studentProfile()->create(['learner_type' => 'general']);

        $this->actingAs($learner)->get(route('account'))->assertOk()->assertSee('Show vowel marks (tashkeel)');
        $this->actingAs($learner)->put(route('account.update'), [
            'name' => $learner->name, 'locale' => 'en', 'timezone' => 'Asia/Riyadh', 'learner_type' => 'general',
            'show_transliteration' => '0', 'show_tashkeel' => '1',
        ])->assertRedirect();

        $profile = $learner->fresh()->studentProfile;
        $this->assertFalse($profile->show_transliteration);
        $this->assertTrue($profile->show_tashkeel);
    }
}
