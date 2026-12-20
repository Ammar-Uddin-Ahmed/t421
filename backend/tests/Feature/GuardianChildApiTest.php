<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ChildProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GuardianChildApiTest extends TestCase
{
    use RefreshDatabase;

    /** These tests cover the parent flow itself, so they run with its gate open; the shipped default is off (G-2). */
    protected function setUp(): void
    {
        parent::setUp();
        config(['lisan.features.parent_registration' => true]);
    }

    private function registerPayload(array $override = []): array
    {
        return array_merge([
            'name' => 'Pat Parent',
            'email' => 'pat@example.test',
            'password' => 'password-123',
            'password_confirmation' => 'password-123',
        ], $override);
    }

    public function test_a_parent_can_register_and_gets_the_parent_role(): void
    {
        $response = $this->postJson('/api/v1/auth/register-parent', $this->registerPayload())->assertCreated();

        $response->assertJsonPath('user.role', 'parent')->assertJsonStructure(['token']);
        $this->assertSame(UserRole::Parent, User::where('email', 'pat@example.test')->first()->role);
    }

    public function test_a_parent_can_log_in_through_the_api(): void
    {
        User::factory()->parent()->create(['email' => 'p@example.test']);

        $this->postJson('/api/v1/auth/login', ['email' => 'p@example.test', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('user.role', 'parent');
    }

    public function test_a_parent_creates_a_child_profile_with_an_age_band_and_no_birth_date(): void
    {
        $parent = User::factory()->parent()->create();
        Sanctum::actingAs($parent);

        $response = $this->postJson('/api/v1/children', ['nickname' => 'Zed', 'age_band' => '9-12'])->assertCreated();

        $response->assertJsonPath('data.nickname', 'Zed')->assertJsonPath('data.age_band', '9-12')
            ->assertJsonPath('data.show_on_leaderboard', false);
        $this->assertArrayNotHasKey('date_of_birth', $response->json('data'));
        $this->assertSame($parent->id, ChildProfile::first()->guardian_id);
    }

    public function test_an_adult_band_or_a_birth_date_is_not_accepted_for_a_child(): void
    {
        Sanctum::actingAs(User::factory()->parent()->create());

        $this->postJson('/api/v1/children', ['nickname' => 'Zed', 'age_band' => '18+'])->assertUnprocessable()->assertJsonValidationErrors('age_band');
        $this->postJson('/api/v1/children', ['nickname' => 'Zed'])->assertUnprocessable()->assertJsonValidationErrors('age_band');
        $this->postJson('/api/v1/children', ['nickname' => 'Zed', 'age_band' => '9-12', 'date_of_birth' => '2016-01-01'])->assertCreated();
        $this->assertNull(ChildProfile::first()->getAttributes()['date_of_birth'] ?? null);
    }

    public function test_a_parent_only_lists_their_own_children(): void
    {
        $parent = User::factory()->parent()->create();
        ChildProfile::factory()->create(['guardian_id' => $parent->id, 'nickname' => 'Mine']);
        ChildProfile::factory()->create(['nickname' => 'Theirs']);
        Sanctum::actingAs($parent);

        $this->getJson('/api/v1/children')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.nickname', 'Mine');
    }

    public function test_another_guardian_cannot_view_change_or_delete_a_child(): void
    {
        $child = ChildProfile::factory()->create();
        Sanctum::actingAs(User::factory()->parent()->create());

        $this->getJson("/api/v1/children/{$child->id}")->assertForbidden();
        $this->patchJson("/api/v1/children/{$child->id}", ['nickname' => 'X'])->assertForbidden();
        $this->deleteJson("/api/v1/children/{$child->id}")->assertForbidden();
        $this->assertDatabaseHas('child_profiles', ['id' => $child->id]);
    }

    public function test_students_tutors_and_admins_cannot_use_the_children_api(): void
    {
        $child = ChildProfile::factory()->create();
        foreach ([User::factory()->student(), User::factory()->tutor(), User::factory()->admin()] as $factory) {
            Sanctum::actingAs($factory->create());
            $this->getJson('/api/v1/children')->assertForbidden();
            $this->postJson('/api/v1/children', ['nickname' => 'Z', 'age_band' => '9-12'])->assertForbidden();
            $this->getJson("/api/v1/children/{$child->id}")->assertForbidden();
        }
    }

    public function test_deleting_a_parent_removes_their_children(): void
    {
        $child = ChildProfile::factory()->create();
        $child->guardian->delete();

        $this->assertDatabaseMissing('child_profiles', ['id' => $child->id]);
    }
}
