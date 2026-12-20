<?php

namespace Tests\Feature;

use App\Models\FeatureFlagAudit;
use App\Models\User;
use App\Services\Features;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

/** Server-controlled flags (F-103): per app, per environment, audited, and a per-app row can only switch a feature off. */
class FeatureFlagsTest extends TestCase
{
    use RefreshDatabase;

    private function features(): Features
    {
        return app(Features::class);
    }

    public function test_safety_gates_are_off_by_default_and_in_the_env_example(): void
    {
        $example = file_get_contents(base_path('.env.example'));

        foreach (['live_sessions' => 'LIVE_SESSIONS', 'parent_registration' => 'PARENT_REGISTRATION'] as $key => $env) {
            $this->assertFalse($this->features()->enabled($key, 'pro'));
            $this->assertFalse($this->features()->enabled($key, 'quran'));
            $this->assertMatchesRegularExpression("/^LISAN_FEATURE_{$env}=false\\s*$/m", $example);
        }
    }

    public function test_every_registered_flag_has_a_label_description_and_gate_marker(): void
    {
        foreach ($this->features()->registry() as $key => $info) {
            $this->assertNotEmpty($info['label'], $key);
            $this->assertNotEmpty($info['description'], $key);
            $this->assertIsBool($info['safety_gate'], $key);
            $this->assertArrayHasKey($key, config('lisan.features'), "{$key} needs an .env default");
        }
    }

    public function test_a_change_is_stored_and_audited_with_actor_and_reason(): void
    {
        $admin = User::factory()->admin()->create();

        $this->features()->set('expert_booking', null, true, $admin, 'Testing the booking screen locally');

        $this->assertTrue($this->features()->enabled('expert_booking', 'pro'));
        $this->assertDatabaseHas('feature_flag_audits', [
            'key' => 'expert_booking', 'app' => null, 'old_value' => false, 'new_value' => true,
            'user_id' => $admin->id, 'actor' => $admin->email, 'environment' => 'testing',
        ]);
    }

    public function test_a_per_app_value_can_switch_a_feature_off_but_never_on(): void
    {
        $this->features()->set('expert_booking', 'quran', true, null, 'Attempt to open for one app only');
        $this->assertFalse($this->features()->enabled('expert_booking', 'quran'), 'off for all apps stays off');

        $this->features()->set('expert_booking', null, true, null, 'Open for every app in this environment');
        $this->features()->set('expert_booking', 'pro', false, null, 'Close for the Arabic app only');

        $this->assertFalse($this->features()->enabled('expert_booking', 'pro'));
        $this->assertTrue($this->features()->enabled('expert_booking', 'quran'));
    }

    public function test_unknown_flags_short_reasons_and_bad_apps_are_refused(): void
    {
        foreach ([
            fn () => $this->features()->set('no_such_flag', null, true, null, 'A long enough reason'),
            fn () => $this->features()->set('expert_booking', null, true, null, 'short'),
            fn () => $this->features()->set('expert_booking', 'combined', false, null, 'A long enough reason'),
        ] as $attempt) {
            try {
                $attempt();
                $this->fail('Expected the change to be refused.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertDatabaseCount('feature_flag_audits', 0);
        $this->assertFalse($this->features()->enabled('no_such_flag'));
    }

    public function test_turning_a_flag_on_in_production_needs_an_approval_reference(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(InvalidArgumentException::class);
        $this->features()->set('live_sessions', null, true, null, 'Provider chosen and DPA reviewed');
    }

    public function test_turning_a_flag_off_in_production_needs_no_approval_and_on_with_approval_is_recorded(): void
    {
        $this->app['env'] = 'production';

        $this->features()->set('live_sessions', null, false, null, 'Emergency stop of live video');
        $audit = $this->features()->set('live_sessions', null, true, null, 'Provider chosen and DPA reviewed', 'Owner email 2027-01-15', 'Counsel memo 2027-01-10');

        $this->assertSame('Owner email 2027-01-15', $audit->approval_reference);
        $this->assertSame('Counsel memo 2027-01-10', $audit->counsel_reference);
        $this->assertSame('production', $audit->environment);
    }

    public function test_child_facing_flags_need_counsel_sign_off_in_every_live_environment(): void
    {
        foreach (['production', 'staging'] as $env) {
            $this->app['env'] = $env;
            foreach (['chat_for_minors', 'live_sessions', 'parent_registration'] as $flag) {
                try {
                    $this->features()->set($flag, null, true, null, 'Owner approved, counsel not yet', 'Owner email 2027-02-01');
                    $this->fail("{$flag} was switched on in {$env} without counsel's sign-off.");
                } catch (InvalidArgumentException $e) {
                    $this->assertStringContainsString('counsel', $e->getMessage());
                }
                $this->assertFalse($this->features()->enabled($flag, 'quran'));
            }
        }
    }

    public function test_a_flag_that_is_not_child_facing_needs_only_the_owners_approval(): void
    {
        $this->app['env'] = 'staging';

        $this->features()->set('expert_booking', null, true, null, 'Owner approved the booking pilot', 'Owner email 2027-02-02');
        $this->assertTrue($this->features()->enabled('expert_booking', 'pro'));
    }

    public function test_every_flag_is_marked_child_facing_or_not_and_live_environments_are_a_setting(): void
    {
        foreach ($this->features()->registry() as $key => $info) {
            $this->assertIsBool($info['child_facing'] ?? null, $key);
        }
        $this->assertSame(['production', 'staging'], array_values(config('lisan.live_environments')));
    }

    public function test_audit_rows_cannot_be_changed_or_deleted(): void
    {
        $audit = $this->features()->set('expert_booking', null, true, null, 'A long enough reason');

        try {
            $audit->update(['reason' => 'rewritten history']);
            $this->fail('Audit row was updated.');
        } catch (LogicException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(LogicException::class);
        $audit->delete();
    }

    public function test_the_features_api_returns_values_for_the_calling_app(): void
    {
        $this->features()->set('expert_booking', null, true, null, 'Open for every app in this environment');
        $this->features()->set('expert_booking', 'pro', false, null, 'Close for the Arabic app only');

        $this->getJson('/api/v1/features', ['X-Lisan-App' => 'quran'])
            ->assertOk()
            ->assertJsonPath('data.app', 'quran')
            ->assertJsonPath('data.flags.expert_booking', true)
            ->assertJsonPath('data.flags.live_sessions', false);

        $this->getJson('/api/v1/features', ['X-Lisan-App' => 'pro'])
            ->assertJsonPath('data.flags.expert_booking', false);
    }

    public function test_the_console_command_lists_and_changes_flags(): void
    {
        $this->artisan('lisan:flag')->assertSuccessful();

        $this->artisan('lisan:flag', ['key' => 'expert_booking', '--on' => true, '--reason' => 'Local testing of booking'])
            ->assertSuccessful();
        $this->assertTrue($this->features()->enabled('expert_booking', 'pro'));
        $this->assertSame('console', FeatureFlagAudit::query()->sole()->actor);

        $this->artisan('lisan:flag', ['key' => 'expert_booking', '--on' => true, '--off' => true, '--reason' => 'Both options given'])
            ->assertExitCode(2);
    }

    public function test_only_admins_see_the_flag_screen(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin/feature-flag-audits')->assertOk();
        $this->actingAs(User::factory()->tutor()->create())->get('/admin/feature-flag-audits')->assertForbidden();
    }
}
