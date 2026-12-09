<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\Track;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Smoke test every customer-facing page in both languages against the demo dataset.
 */
class PortalPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    public function test_public_pages_render_in_english_and_arabic(): void
    {
        foreach (['en', 'ar'] as $locale) {
            $this->withSession(['locale' => $locale]);

            $this->get('/')->assertOk()->assertSee($locale === 'ar' ? 'dir="rtl"' : 'dir="ltr"', false);
            $this->get('/tracks/professionals')->assertOk();
            $this->get('/tracks/quran')->assertOk();
            $this->get('/courses/business-arabic-foundations')->assertOk();
            $this->get('/login')->assertOk();
            $this->get('/register')->assertOk();
        }
    }

    public function test_learner_pages_render(): void
    {
        $student = User::where('email', 'student@lisan.test')->firstOrFail();
        $enrollment = $student->enrollments()->firstOrFail();
        $lesson = $enrollment->course->lessons()->first();

        $this->actingAs($student);
        $this->get('/dashboard')->assertOk()->assertSee('Business Arabic Foundations');
        $this->get(route('learn.show', $enrollment))->assertOk();
        $this->get(route('learn.lesson', [$enrollment, $lesson]))->assertOk();
        // Open the seeded thread that holds this message (conversation order can tie on PostgreSQL).
        $thread = Message::where('body', 'like', '%حضرتك%')->value('conversation_id');
        $this->get('/chat/'.$thread)->assertOk()->assertSee('حضرتك');
        $this->get('/account')->assertOk()->assertSee('INV-');
        $this->get(route('invoices.download', $student->invoices()->first()))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_staff_are_redirected_to_their_panels(): void
    {
        $this->actingAs(User::where('email', 'admin@lisan.test')->first())->get('/dashboard')->assertRedirect('/admin');
        $this->actingAs(User::where('email', 'tutor.omar@lisan.test')->first())->get('/dashboard')->assertRedirect('/tutor');
    }

    public function test_web_registration_creates_student_with_profile(): void
    {
        $this->post('/register', [
            'name' => 'New Learner',
            'email' => 'new@example.com',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
            'preferred_track_id' => Track::where('code', Track::QURAN)->value('id'),
            'learner_type' => 'professional',
            'age' => 29,
        ])->assertRedirect('/tracks/quran');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('student_profiles', ['learner_type' => 'professional', 'preferred_track_id' => Track::where('code', Track::QURAN)->value('id')]);
    }
}
