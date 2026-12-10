<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Exceptions\PhraseReviewException;
use App\Models\Dialect;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonPhrase;
use App\Models\PhraseVariant;
use App\Models\PhraseWord;
use App\Models\TutorProfile;
use App\Models\User;
use App\Services\PhraseService;
use Database\Seeders\DialectSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

class PhraseContentTest extends TestCase
{
    use CreatesCatalog, RefreshDatabase;

    private Lesson $lesson;

    private User $learner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DialectSeeder::class);
        $cohort = $this->createCohort();
        $this->lesson = $cohort->course->lessons()->first();
        $this->learner = User::factory()->student()->create();
        $this->enroll($this->learner, $cohort);
    }

    private function enroll(User $user, $cohort, EnrollmentStatus $status = EnrollmentStatus::Active): void
    {
        Enrollment::create([
            'user_id' => $user->id, 'course_id' => $cohort->course_id, 'cohort_id' => $cohort->id,
            'status' => $status, 'enrolled_at' => now(),
        ]);
    }

    private function dialectId(string $code): int
    {
        return Dialect::where('code', $code)->value('id');
    }

    private function phrase(array $attributes = [], ?Lesson $lesson = null): LessonPhrase
    {
        return LessonPhrase::factory()->create(['lesson_id' => ($lesson ?? $this->lesson)->id, 'meaning_en' => 'How much is this?', ...$attributes]);
    }

    private function variant(LessonPhrase $phrase, string $code, string $state = 'published', array $attributes = []): PhraseVariant
    {
        return PhraseVariant::factory()->{$state}()->create([
            'lesson_phrase_id' => $phrase->id, 'dialect_id' => $this->dialectId($code), 'text_ar' => "نص-{$code}", ...$attributes,
        ]);
    }

    /** Adds a word to a published variant without un-publishing it (raw restore of the review fields). */
    private function seedWord(PhraseVariant $variant, array $attributes): PhraseWord
    {
        $review = $variant->fresh()->only(['status', 'reviewed_by', 'reviewed_at', 'reviewer_credential_en', 'reviewer_credential_ar']);
        $word = PhraseWord::factory()->create([...$attributes, 'phrase_variant_id' => $variant->id]);
        DB::table('phrase_variants')->where('id', $variant->id)->update($review);

        return $word;
    }

    private function getPhrases(?string $dialect = null, array $headers = [], ?User $as = null, ?Lesson $lesson = null)
    {
        $lesson ??= $this->lesson;
        $query = $dialect ? "?dialect={$dialect}" : '';

        return $this->actingAs($as ?? $this->learner, 'sanctum')->getJson("/api/v1/lessons/{$lesson->id}/phrases{$query}", $headers);
    }

    public function test_only_published_variants_are_returned(): void
    {
        $phrase = $this->phrase();
        $this->variant($phrase, 'gulf', 'draft');
        $this->variant($phrase, 'egyptian', 'inReview');
        $this->variant($this->phrase(['meaning_en' => 'Second']), 'gulf', 'draft');

        $this->getPhrases('gulf')->assertOk()
            ->assertJsonPath('data.phrases', [])
            ->assertJsonPath('data.available_dialects', []);

        $this->actingAs($this->learner, 'sanctum')->getJson("/api/v1/phrases/{$phrase->id}/variants/gulf")->assertNotFound();
    }

    public function test_published_response_shape_and_reviewer_name(): void
    {
        $phrase = $this->phrase(['tip_en' => 'A tip', 'tip_ar' => 'نصيحة']);
        $variant = $this->variant($phrase, 'gulf', attributes: ['transliteration' => 'bikam haatha?']);
        $this->seedWord($variant, ['phrase_variant_id' => $variant->id, 'position' => 1, 'text_ar' => 'بكم', 'gloss_en' => 'how much', 'gloss_ar' => 'كم السعر']);

        $this->getPhrases('gulf')->assertOk()->assertExactJson(['data' => [
            'lesson_id' => $this->lesson->id,
            'dialect' => 'gulf',
            'available_dialects' => ['gulf'],
            'phrases' => [[
                'id' => $phrase->id,
                'meaning' => 'How much is this?',
                'text_ar' => 'نص-gulf',
                'transliteration' => 'bikam haatha?',
                'audio_url' => null,
                'tip' => 'A tip',
                'reviewer' => ['name' => 'Layla K.', 'credential' => 'native speaker', 'reviewed_at' => now()->toDateString()],
                'words' => [['position' => 1, 'text_ar' => 'بكم', 'gloss' => 'how much']],
                'accent_used' => 'gulf',
            ]],
        ]]);

        $this->actingAs($this->learner, 'sanctum')->getJson("/api/v1/phrases/{$phrase->id}/variants/gulf")
            ->assertOk()->assertJsonPath('data.accent_used', 'gulf')->assertJsonPath('data.words.0.gloss', 'how much');
    }

    public function test_interface_locale_picks_arabic_wording_with_english_fallback(): void
    {
        $phrase = $this->phrase(['meaning_ar' => 'بكم؟', 'tip_en' => 'English tip', 'tip_ar' => null]);
        $variant = $this->variant($phrase, 'gulf');
        $this->seedWord($variant, ['phrase_variant_id' => $variant->id, 'position' => 1, 'gloss_en' => 'how much', 'gloss_ar' => 'كم']);
        $this->seedWord($variant, ['phrase_variant_id' => $variant->id, 'position' => 2, 'gloss_en' => 'this', 'gloss_ar' => null]);

        $row = $this->getPhrases('gulf', ['Accept-Language' => 'ar'])->assertOk()->json('data.phrases.0');

        $this->assertSame('بكم؟', $row['meaning']);
        $this->assertSame('English tip', $row['tip']);
        $this->assertSame('متحدث أصلي', $row['reviewer']['credential']);
        $this->assertSame(['كم', 'this'], array_column($row['words'], 'gloss'));
    }

    public function test_accent_fallback_order_and_accent_used(): void
    {
        $profileDialect = $this->dialectId('levantine');
        $this->learner->studentProfile()->create(['dialect_id' => $profileDialect]);

        $both = $this->phrase(['sort' => 1, 'meaning_en' => 'Both']);
        $this->variant($both, 'gulf');
        $this->variant($both, 'levantine');
        $this->variant($both, 'msa');

        $msaOnly = $this->phrase(['sort' => 2, 'meaning_en' => 'Msa']);
        $this->variant($msaOnly, 'msa');
        $this->variant($msaOnly, 'egyptian');

        $others = $this->phrase(['sort' => 3, 'meaning_en' => 'Others']);
        $this->variant($others, 'iraqi');
        $this->variant($others, 'egyptian');

        $draftOnly = $this->phrase(['sort' => 4, 'meaning_en' => 'Draft chosen']);
        $this->variant($draftOnly, 'gulf', 'draft');
        $this->variant($draftOnly, 'egyptian');

        $used = collect($this->getPhrases('gulf')->assertOk()->json('data.phrases'))->pluck('accent_used', 'meaning')->all();

        $this->assertSame([
            'Both' => 'gulf',            // chosen
            'Msa' => 'msa',              // no chosen, no profile accent: msa before egyptian
            'Others' => 'egyptian',      // others by dialect sort (egyptian before iraqi)
            'Draft chosen' => 'egyptian', // a draft of the chosen accent is never used
        ], $used);

        $viaProfile = collect($this->getPhrases('maghrebi')->json('data.phrases'))->pluck('accent_used', 'meaning')->all();
        $this->assertSame('levantine', $viaProfile['Both']); // chosen missing, then the profile accent
    }

    public function test_access_requires_active_enrollment_or_preview(): void
    {
        $this->variant($this->phrase(), 'gulf');
        $other = $this->createCohort();
        $otherLesson = $other->course->lessons()->first();
        $otherPhrase = $this->phrase(lesson: $otherLesson);
        $this->variant($otherPhrase, 'gulf');

        $this->getPhrases(lesson: $otherLesson)->assertNotFound();
        $this->actingAs($this->learner, 'sanctum')->getJson("/api/v1/phrases/{$otherPhrase->id}/variants/gulf")->assertNotFound();

        $otherLesson->update(['is_preview' => true]);
        $this->getPhrases(lesson: $otherLesson)->assertOk()->assertJsonCount(1, 'data.phrases');
        $this->actingAs($this->learner, 'sanctum')->getJson("/api/v1/phrases/{$otherPhrase->id}/variants/gulf")->assertOk();

        $dropped = User::factory()->student()->create();
        $this->enroll($dropped, $this->lesson->module->course->cohorts()->first(), EnrollmentStatus::Cancelled);
        $this->getPhrases(as: $dropped)->assertNotFound();

    }

    public function test_guests_get_401(): void
    {
        $phrase = $this->phrase();
        $this->variant($phrase, 'gulf');

        $this->getJson("/api/v1/lessons/{$this->lesson->id}/phrases")->assertUnauthorized();
        $this->getJson("/api/v1/phrases/{$phrase->id}/variants/gulf")->assertUnauthorized();
    }

    public function test_audio_url_is_null_without_a_file_and_signed_when_present(): void
    {
        Storage::fake('local', ['serve' => true]);
        $phrase = $this->phrase();
        $this->variant($phrase, 'gulf', attributes: ['audio_path' => 'phrase-audio/missing.mp3']);
        $this->variant($phrase, 'egyptian', attributes: ['audio_path' => 'phrase-audio/real.mp3']);
        Storage::disk('local')->put('phrase-audio/real.mp3', 'x');

        $this->assertNull($this->getPhrases('gulf')->json('data.phrases.0.audio_url'));

        $url = $this->getPhrases('egyptian')->json('data.phrases.0.audio_url');
        $this->assertStringContainsString('expiration=', $url);
    }

    public function test_enrollment_payload_has_phrases_flag_for_published_only(): void
    {
        $enrollment = $this->learner->enrollments()->first();
        $first = $this->lesson;
        $second = $first->module->lessons()->where('id', '!=', $first->id)->first();
        $this->variant($this->phrase(), 'gulf', 'published');
        $this->variant($this->phrase(lesson: $second), 'gulf', 'draft');

        $lessons = collect($this->actingAs($this->learner, 'sanctum')->getJson("/api/v1/enrollments/{$enrollment->id}")
            ->assertOk()->json('data.modules.0.lessons'))->pluck('has_phrases', 'id')->all();

        $this->assertTrue($lessons[$first->id]);
        $this->assertFalse($lessons[$second->id]);
    }

    public function test_publishing_without_a_qualified_reviewer_is_refused_by_the_application(): void
    {
        $variant = $this->variant($this->phrase(), 'gulf', 'draft');
        $service = app(PhraseService::class);

        $student = User::factory()->student()->create();
        $plainTutor = User::factory()->tutor()->create();
        TutorProfile::updateOrCreate(['user_id' => $plainTutor->id]);
        $inactiveAdmin = User::factory()->admin()->create(['is_active' => false]);

        foreach ([$student, $plainTutor, $inactiveAdmin] as $reviewer) {
            try {
                $service->publish($variant, $reviewer, 'x', 'y');
                $this->fail('Publish should have been refused.');
            } catch (PhraseReviewException) {
                $this->assertSame('draft', $variant->fresh()->status);
            }
        }

        try {
            $variant->update(['status' => 'published']);
            $this->fail('A model save without a reviewer must be refused.');
        } catch (PhraseReviewException) {
            $this->assertSame('draft', $variant->fresh()->status);
        }

        try {
            $variant->update(['status' => 'published', 'reviewed_by' => $student->id, 'reviewed_at' => now()]);
            $this->fail('A non-reviewer must be refused.');
        } catch (PhraseReviewException) {
            $this->assertSame('draft', $variant->fresh()->status);
        }
    }

    public function test_admin_and_flagged_tutor_can_publish_and_unpublish(): void
    {
        $service = app(PhraseService::class);
        $admin = User::factory()->admin()->create();
        $tutor = User::factory()->tutor()->create();
        TutorProfile::updateOrCreate(['user_id' => $tutor->id], ['is_content_reviewer' => true]);

        $first = $this->variant($this->phrase(), 'gulf', 'draft');
        $second = $this->variant($this->phrase(), 'gulf', 'inReview');

        $service->publish($first, $admin, 'native Gulf speaker', 'متحدث خليجي');
        $service->publish($second, $tutor);

        $this->assertSame('published', $first->fresh()->status);
        $this->assertSame($admin->id, $first->fresh()->reviewed_by);
        $this->assertSame('native Gulf speaker', $first->fresh()->reviewer_credential_en);
        $this->assertSame($tutor->id, $second->fresh()->reviewed_by);

        $service->unpublish($first);
        $this->assertSame('draft', $first->fresh()->status);
    }

    private function assertGoneFromApi(PhraseVariant $variant): void
    {
        $this->assertSame('draft', $variant->fresh()->status);
        $this->assertNull($variant->fresh()->reviewed_by);
        $this->assertNull($variant->fresh()->reviewed_at);
        $this->assertNull($variant->fresh()->reviewer_credential_en);
        $this->getPhrases('gulf')->assertOk()->assertJsonPath('data.phrases', []);
    }

    public function test_editing_variant_content_reverts_it_to_draft_and_it_can_be_republished(): void
    {
        $variant = $this->variant($this->phrase(), 'gulf');
        $this->getPhrases('gulf')->assertJsonCount(1, 'data.phrases');

        foreach (['text_ar' => 'نص جديد', 'transliteration' => 'new', 'audio_path' => 'phrase-audio/x.mp3'] as $field => $value) {
            $variant->fresh()->update(['status' => 'published', 'reviewed_by' => User::factory()->admin()->create()->id, 'reviewed_at' => now()]);
            $variant->refresh()->update([$field => $value]);
            $this->assertGoneFromApi($variant);
        }

        $admin = User::factory()->admin()->create();
        app(PhraseService::class)->publish($variant->fresh(), $admin, 'native speaker');
        $this->getPhrases('gulf')->assertJsonCount(1, 'data.phrases');
    }

    public function test_editing_adding_or_removing_a_word_reverts_to_draft(): void
    {
        $variant = $this->variant($this->phrase(), 'gulf');
        $word = PhraseWord::factory()->create(['phrase_variant_id' => $variant->id, 'position' => 1, 'gloss_en' => 'how much']);
        $admin = User::factory()->admin()->create();
        $service = app(PhraseService::class);

        $service->publish($variant->fresh(), $admin);
        $word->update(['gloss_en' => 'how many']);
        $this->assertGoneFromApi($variant);

        $service->publish($variant->fresh(), $admin);
        PhraseWord::factory()->create(['phrase_variant_id' => $variant->id, 'position' => 2, 'gloss_en' => 'this']);
        $this->assertGoneFromApi($variant);

        $service->publish($variant->fresh(), $admin);
        $word->delete();
        $this->assertGoneFromApi($variant);
    }

    public function test_editing_phrase_meaning_or_tip_reverts_all_its_variants(): void
    {
        $phrase = $this->phrase();
        $gulf = $this->variant($phrase, 'gulf');
        $egyptian = $this->variant($phrase, 'egyptian');

        $phrase->update(['tip_en' => 'A new tip']);

        $this->assertSame('draft', $gulf->fresh()->status);
        $this->assertSame('draft', $egyptian->fresh()->status);
    }

    public function test_unrelated_edits_keep_the_variant_published(): void
    {
        $phrase = $this->phrase();
        $variant = $this->variant($phrase, 'gulf');
        $word = $this->seedWord($variant, ['phrase_variant_id' => $variant->id, 'position' => 1, 'gloss_en' => 'how much']);

        $phrase->update(['sort' => 9]);
        $word->update(['position' => 5]);
        $word->save();
        $variant->refresh()->update(['reviewer_credential_en' => 'updated credential']);
        $variant->touch();

        $this->assertSame('published', $variant->fresh()->status);
        $this->assertNotNull($variant->fresh()->reviewed_by);
    }

    public function test_postgres_check_constraint_exists(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('The CHECK constraint is added on PostgreSQL only.');
        }

        $this->assertTrue(DB::table('pg_constraint')->where('conname', 'phrase_variants_published_needs_reviewer')->exists());

        $variant = $this->variant($this->phrase(), 'gulf', 'draft');
        $this->expectException(QueryException::class);
        DB::table('phrase_variants')->where('id', $variant->id)->update(['status' => 'published']);
    }
}
