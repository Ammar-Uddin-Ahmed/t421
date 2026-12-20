<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ChildProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Parent: manages own children only. Child: no login, no account. Staff and students: no access to child profiles. */
class RolesAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    /** These tests cover the parent flow itself, so they run with its gate open; the shipped default is off (G-2). */
    protected function setUp(): void
    {
        parent::setUp();
        config(['lisan.features.parent_registration' => true]);
    }

    public function test_only_the_guardian_can_use_a_child_profile(): void
    {
        $child = ChildProfile::factory()->create();

        foreach ([UserRole::Student, UserRole::Tutor, UserRole::Admin] as $role) {
            Sanctum::actingAs(User::factory()->create(['role' => $role]));
            $this->getJson('/api/v1/children')->assertForbidden();
            $this->getJson("/api/v1/children/{$child->id}")->assertForbidden();
            $this->postJson('/api/v1/children', ['nickname' => 'N', 'age_band' => '6-8'])->assertForbidden();
            $this->deleteJson("/api/v1/children/{$child->id}")->assertForbidden();
        }

        Sanctum::actingAs(User::factory()->parent()->create());
        $this->getJson("/api/v1/children/{$child->id}")->assertForbidden();
        $this->assertDatabaseHas('child_profiles', ['id' => $child->id]);
    }

    public function test_a_deactivated_guardian_loses_access(): void
    {
        $parent = User::factory()->parent()->create(['is_active' => false]);
        $child = ChildProfile::factory()->create(['guardian_id' => $parent->id]);
        Sanctum::actingAs($parent);

        $this->getJson("/api/v1/children/{$child->id}")->assertForbidden();
    }

    public function test_children_have_no_login_of_their_own(): void
    {
        $this->assertFalse(Schema::hasColumn('child_profiles', 'password'));
        $this->assertFalse(Schema::hasColumn('child_profiles', 'email'));
    }

    public function test_parents_cannot_enter_staff_panels(): void
    {
        $parent = User::factory()->parent()->create();

        $this->actingAs($parent)->get('/admin')->assertForbidden();
        $this->actingAs($parent)->get('/tutor')->assertForbidden();
        $this->actingAs($parent)->get('/teach')->assertForbidden();
    }
}
