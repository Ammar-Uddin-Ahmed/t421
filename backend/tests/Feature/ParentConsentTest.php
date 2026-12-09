<?php

namespace Tests\Feature;

use App\Models\ChildProfile;
use App\Models\GuardianConsent;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ParentConsentTest extends TestCase
{
    use RefreshDatabase;

    /** These tests cover the parent flow itself, so they run with its gate open; the shipped default is off (G-2). */
    protected function setUp(): void
    {
        parent::setUp();
        config(['lisan.features.parent_registration' => true]);
    }

    /** @return array<string, mixed> */
    private function body(): array
    {
        return [
            'policy_version' => config('lisan.consent.version'),
            'guardian_declaration' => true,
            'special_category_notice' => true,
        ];
    }

    public function test_unverified_parent_cannot_give_consent(): void
    {
        $parent = User::factory()->parent()->unverified()->create();
        $child = ChildProfile::factory()->create(['guardian_id' => $parent->id]);
        Sanctum::actingAs($parent);

        $this->postJson("/api/v1/children/{$child->id}/consent", $this->body())
            ->assertForbidden()->assertJsonPath('code', 'email_unverified');
        $this->assertDatabaseCount('guardian_consents', 0);
    }

    public function test_verified_parent_gives_consent_with_version_and_timestamp(): void
    {
        $parent = User::factory()->parent()->create();
        $child = ChildProfile::factory()->create(['guardian_id' => $parent->id]);
        Sanctum::actingAs($parent);

        $this->postJson("/api/v1/children/{$child->id}/consent", $this->body())
            ->assertCreated()->assertJsonPath('data.has_consent', true);

        $row = GuardianConsent::firstOrFail();
        $this->assertSame(config('lisan.consent.version'), $row->policy_version);
        $this->assertSame('email_verified_parent', $row->method);
        $this->assertNotNull($row->consented_at);
        $this->assertTrue($child->refresh()->hasActiveConsent());
    }

    public function test_declarations_are_required_and_version_must_be_current(): void
    {
        $parent = User::factory()->parent()->create();
        $child = ChildProfile::factory()->create(['guardian_id' => $parent->id]);
        Sanctum::actingAs($parent);

        $this->postJson("/api/v1/children/{$child->id}/consent", ['policy_version' => 'old'])->assertUnprocessable();
    }

    public function test_withdrawal_ends_consent_and_keeps_the_record(): void
    {
        $parent = User::factory()->parent()->create();
        $child = ChildProfile::factory()->create(['guardian_id' => $parent->id]);
        GuardianConsent::factory()->create(['child_profile_id' => $child->id]);
        Sanctum::actingAs($parent);

        $this->deleteJson("/api/v1/children/{$child->id}/consent")
            ->assertOk()->assertJsonPath('data.has_consent', false);

        $this->assertFalse($child->refresh()->hasActiveConsent());
        $this->assertNotNull(GuardianConsent::firstOrFail()->withdrawn_at);
    }

    public function test_consent_for_an_old_policy_version_does_not_count(): void
    {
        $child = ChildProfile::factory()->create();
        GuardianConsent::factory()->create(['child_profile_id' => $child->id, 'policy_version' => 'older']);

        $this->assertFalse($child->hasActiveConsent());
    }

    public function test_another_parent_cannot_touch_consent(): void
    {
        $child = ChildProfile::factory()->create();
        Sanctum::actingAs(User::factory()->parent()->create());

        $this->postJson("/api/v1/children/{$child->id}/consent", $this->body())->assertForbidden();
        $this->deleteJson("/api/v1/children/{$child->id}/consent")->assertForbidden();
    }

    public function test_signed_link_verifies_email_and_tampered_link_fails(): void
    {
        $parent = User::factory()->parent()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $parent->id, 'hash' => sha1($parent->email)]);

        $this->get($url.'x')->assertForbidden();
        $this->assertFalse($parent->refresh()->hasVerifiedEmail());

        $this->get($url)->assertOk();
        $this->assertTrue($parent->refresh()->hasVerifiedEmail());
    }

    public function test_registering_a_parent_sends_the_confirmation_email(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/register-parent', [
            'name' => 'Test Parent', 'email' => 'p@example.test', 'password' => 'password-123', 'password_confirmation' => 'password-123',
        ])->assertCreated();

        Notification::assertSentTo(User::where('email', 'p@example.test')->first(), VerifyEmail::class);
    }
}
