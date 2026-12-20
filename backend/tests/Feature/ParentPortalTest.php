<?php

namespace Tests\Feature;

use App\Models\ChildProfile;
use App\Models\GuardianConsent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentPortalTest extends TestCase
{
    use RefreshDatabase;

    /** These tests cover the parent flow itself, so they run with its gate open; the shipped default is off (G-2). */
    protected function setUp(): void
    {
        parent::setUp();
        config(['lisan.features.parent_registration' => true]);
    }

    public function test_parent_can_register_on_the_web_and_land_in_the_portal(): void
    {
        $this->post('/register/parent', ['name' => 'Test Parent', 'email' => 'pp@example.test', 'password' => 'password-123', 'password_confirmation' => 'password-123'])
            ->assertRedirect(route('parent.home'));

        $this->assertSame('parent', User::where('email', 'pp@example.test')->firstOrFail()->role->value);
        $this->get('/parent')->assertOk()->assertSee('Confirm your email address');
    }

    public function test_parent_logs_in_and_is_sent_to_the_portal_while_staff_cannot_use_this_login(): void
    {
        $parent = User::factory()->parent()->create(['password' => 'password-123']);
        $this->post('/login', ['email' => $parent->email, 'password' => 'password-123'])->assertRedirect(route('dashboard'));
        $this->get('/dashboard')->assertRedirect(route('parent.home'));
        auth()->logout();

        $tutor = User::factory()->create(['role' => 'tutor', 'password' => 'password-123']);
        $this->post('/login', ['email' => $tutor->email, 'password' => 'password-123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_parent_adds_a_child_with_an_age_band_only(): void
    {
        $parent = User::factory()->parent()->create();

        $this->actingAs($parent)->post('/parent/children', ['nickname' => 'Starfish', 'age_band' => '6-8'])->assertRedirect();
        $this->assertDatabaseHas('child_profiles', ['guardian_id' => $parent->id, 'nickname' => 'Starfish', 'age_band' => '6-8', 'show_on_leaderboard' => false]);

        $this->post('/parent/children', ['nickname' => 'Adult', 'age_band' => '18+'])->assertSessionHasErrors('age_band');
        $this->post('/parent/children', ['nickname' => 'X', 'age_band' => '6-8', 'date_of_birth' => '2018-01-01'])->assertRedirect();
        $this->assertDatabaseMissing('child_profiles', ['nickname' => 'X', 'age_band' => null]);
    }

    public function test_consent_can_be_given_and_withdrawn_from_the_portal(): void
    {
        $parent = User::factory()->parent()->create();
        $child = ChildProfile::factory()->create(['guardian_id' => $parent->id]);
        $this->actingAs($parent);

        $this->post("/parent/children/{$child->id}/consent", [])->assertSessionHasErrors('guardian_declaration');
        $this->post("/parent/children/{$child->id}/consent", ['guardian_declaration' => 1, 'special_category_notice' => 1])->assertRedirect();
        $this->assertTrue($child->refresh()->hasActiveConsent());
        $this->get("/parent/children/{$child->id}")->assertOk()->assertSee('Withdraw consent');

        $this->delete("/parent/children/{$child->id}/consent")->assertRedirect();
        $this->assertFalse($child->refresh()->hasActiveConsent());
    }

    public function test_unverified_parent_cannot_consent_on_the_web(): void
    {
        $parent = User::factory()->parent()->unverified()->create();
        $child = ChildProfile::factory()->create(['guardian_id' => $parent->id]);

        $this->actingAs($parent)->post("/parent/children/{$child->id}/consent", ['guardian_declaration' => 1, 'special_category_notice' => 1])->assertSessionHasErrors('consent');
        $this->assertDatabaseCount('guardian_consents', 0);
    }

    public function test_other_parents_students_and_guests_are_kept_out(): void
    {
        $child = ChildProfile::factory()->create();
        GuardianConsent::factory()->create(['child_profile_id' => $child->id]);

        $this->get('/parent')->assertRedirect();
        $this->actingAs(User::factory()->create())->get('/parent')->assertForbidden();
        $this->actingAs(User::factory()->parent()->create())->get("/parent/children/{$child->id}")->assertForbidden();
        $this->delete("/parent/children/{$child->id}/consent")->assertForbidden();
        $this->delete("/parent/children/{$child->id}")->assertForbidden();
        $this->assertDatabaseHas('child_profiles', ['id' => $child->id]);
    }
}
