<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\KidReaderPosition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/**
 * Kids mode (F-117, F-010): child accounts get their own home and the one-ayah-per-screen reader; adults never do.
 * Fixtures are fake test text, never Quran wording (ground rule 3).
 */
class KidsModeTest extends TestCase
{
    use CreatesCatalog;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['lisan.features.kids_mode' => true, 'lisan.features.quran_reader' => true]);
        DB::table('quran_surahs')->insert(['surah' => 1, 'ayah_count' => 3, 'name_ar' => 'اختبار', 'name_transliteration' => 'Test Surah', 'name_en' => 'Test', 'revelation_type' => 'meccan', 'revelation_order' => 1, 'rukus' => 1, 'source' => 'Tanzil Project', 'source_version' => '9.9', 'file_checksum' => str_repeat('a', 64), 'imported_at' => now()]);
        DB::table('quran_ayat')->insert(array_map(fn (int $a): array => [
            'surah' => 1, 'ayah' => $a, 'text' => "test ayah 1:{$a}", 'source' => 'Tanzil Project', 'source_version' => '9.9',
            'file_checksum' => str_repeat('a', 64), 'imported_at' => now(),
        ], [1, 2, 3]));
    }

    private function child(string $name = 'Sara Test'): User
    {
        $user = User::factory()->create(['name' => $name]);
        $user->studentProfile()->create(['age_band' => '9-12']);

        return $user;
    }

    private function adult(): User
    {
        $user = User::factory()->create();
        $user->studentProfile()->create(['age_band' => '18+']);

        return $user;
    }

    private function enroll(User $user, Cohort $cohort): Enrollment
    {
        return Enrollment::create([
            'user_id' => $user->id, 'course_id' => $cohort->course_id, 'cohort_id' => $cohort->id,
            'status' => EnrollmentStatus::Active, 'enrolled_at' => now(),
        ]);
    }

    public function test_kids_mode_is_off_by_default_and_only_for_child_accounts(): void
    {
        config(['lisan.features.kids_mode' => false]);
        $this->actingAs($this->child())->getJson('/api/v1/kids/home')->assertNotFound();
        $this->actingAs($this->child())->get('/kids')->assertNotFound();

        config(['lisan.features.kids_mode' => true]);
        $this->actingAs($this->adult())->getJson('/api/v1/kids/home')->assertForbidden();
        $this->actingAs($this->adult())->get('/kids')->assertForbidden();
    }

    public function test_the_child_home_shows_the_next_lesson_as_the_adventure_and_stars_for_finished_lessons(): void
    {
        $child = $this->child();
        $enrollment = $this->enroll($child, $this->createCohort('quran'));
        $first = $enrollment->course->lessons()->orderBy('sort')->first();
        DB::table('lesson_progress')->insert(['enrollment_id' => $enrollment->id, 'lesson_id' => $first->id, 'completed_at' => now()]);

        $this->actingAs($child)->getJson('/api/v1/kids/home')->assertOk()
            ->assertJsonPath('data.name', 'Sara')
            ->assertJsonPath('data.stars', 1)
            ->assertJsonPath('data.adventure.title', 'Lesson 2')
            ->assertJsonPath('data.adventure.stars', 1)
            ->assertJsonPath('data.adventure.total', 2)
            ->assertJsonPath('data.reader', true);

        $this->actingAs($child)->get('/kids')->assertOk()->assertSee('Hi Sara!')->assertSee('Lesson 2')->assertSee('Read with me');
    }

    public function test_a_child_goes_to_kids_mode_from_the_dashboard_while_it_is_on(): void
    {
        $child = $this->child();
        $this->actingAs($child)->get('/dashboard')->assertRedirect(route('kids.home'));

        config(['lisan.features.kids_mode' => false]);
        $this->actingAs($child)->get('/dashboard')->assertOk();
        $this->actingAs($this->adult())->get('/dashboard')->assertOk();
    }

    public function test_the_kid_reader_shows_one_ayah_and_counts_moving_on(): void
    {
        $child = $this->child();

        $this->actingAs($child)->getJson('/api/v1/kids/reader')->assertOk()
            ->assertJsonPath('data.text', 'test ayah 1:1')->assertJsonPath('data.has_previous', false)->assertJsonPath('data.ayah_count', 3);

        $this->actingAs($child)->putJson('/api/v1/kids/reader', ['surah' => 1, 'ayah' => 1])->assertOk()->assertJsonPath('data.ayat_read', 0);
        $this->actingAs($child)->putJson('/api/v1/kids/reader', ['surah' => 1, 'ayah' => 2])->assertOk()->assertJsonPath('data.ayat_read', 1);
        $this->actingAs($child)->putJson('/api/v1/kids/reader', ['surah' => 1, 'ayah' => 1])->assertOk()->assertJsonPath('data.ayat_read', 1);
        $this->actingAs($child)->putJson('/api/v1/kids/reader', ['surah' => 1, 'ayah' => 9])->assertStatus(422);

        $this->actingAs($child)->getJson('/api/v1/kids/reader')->assertOk()->assertJsonPath('data.ayah', 1);
        $this->actingAs($child)->post('/kids/read', ['surah' => 1, 'ayah' => 2])->assertRedirect(route('kids.read', ['surah' => 1, 'ayah' => 2]));
        $this->actingAs($child)->get('/kids/read')->assertOk()->assertSee('test ayah 1:2')->assertSee('Verse 2 of 3');
        $this->assertSame(2, KidReaderPosition::query()->where('user_id', $child->id)->value('ayat_read'));
    }

    public function test_the_reader_needs_the_quran_reader_flag(): void
    {
        config(['lisan.features.quran_reader' => false]);
        $child = $this->child();

        $this->actingAs($child)->getJson('/api/v1/kids/home')->assertOk()->assertJsonPath('data.reader', false);
        $this->actingAs($child)->getJson('/api/v1/kids/reader')->assertNotFound();
        $this->actingAs($child)->get('/kids')->assertOk()->assertDontSee('Read with me');
    }
}
