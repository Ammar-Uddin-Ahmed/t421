<?php

namespace Tests\Feature\Filament;

use App\Filament\Support\EmailRecoveryAuthentication;
use App\Models\User;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/** Multi-factor sign-in for the admin and tutor panels (F-100). */
class StaffMultiFactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_open_their_profile_to_set_up_mfa_in_both_panels(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin/profile')->assertOk()->assertSee('authentication', false);
        $this->actingAs(User::factory()->tutor()->create())->get('/tutor/profile')->assertOk();
        $this->get('/tutor/profile?lang=ar')->assertOk()->assertSee('dir="rtl"', false);
    }

    public function test_the_authenticator_secret_and_recovery_codes_are_encrypted_at_rest_and_never_serialised(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $admin->saveAppAuthenticationRecoveryCodes(['code-one', 'code-two']);

        $row = DB::table('users')->where('id', $admin->id)->first();
        $this->assertStringNotContainsString('JBSWY3DPEHPK3PXP', (string) $row->app_authentication_secret);
        $this->assertStringNotContainsString('code-one', (string) $row->app_authentication_recovery_codes);
        $this->assertSame('JBSWY3DPEHPK3PXP', $admin->fresh()->getAppAuthenticationSecret());
        $this->assertArrayNotHasKey('app_authentication_secret', $admin->fresh()->toArray());
    }

    public function test_mfa_columns_cannot_be_mass_assigned(): void
    {
        $admin = User::factory()->admin()->withoutMfa()->create();
        $admin->fill(['has_email_authentication' => true, 'app_authentication_secret' => 'x'])->save();

        $this->assertFalse($admin->fresh()->hasEmailAuthentication());
        $this->assertNull($admin->fresh()->getAppAuthenticationSecret());
    }

    public function test_a_password_alone_does_not_sign_in_when_email_codes_are_on(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create(['password' => Hash::make('staff-pass-1')]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(Login::class)
            ->fillForm(['email' => $admin->email, 'password' => 'staff-pass-1'])
            ->call('authenticate')
            ->assertSet('userUndertakingMultiFactorAuthentication', fn ($value): bool => filled($value));

        $this->assertGuest();
    }

    public function test_mfa_is_required_on_both_panels_by_default(): void
    {
        $this->assertTrue((bool) config('lisan.staff_session.mfa_required'));
        $this->assertTrue(Filament::getPanel('admin')->isMultiFactorAuthenticationRequired());
        $this->assertTrue(Filament::getPanel('tutor')->isMultiFactorAuthenticationRequired());
        $this->assertMatchesRegularExpression('/^LISAN_STAFF_MFA_REQUIRED=true\s*$/m', (string) file_get_contents(base_path('.env.example')));
    }

    public function test_staff_without_the_authenticator_app_are_sent_to_set_it_up(): void
    {
        $this->actingAs(User::factory()->admin()->withoutMfa()->create())->get('/admin')->assertRedirect();
        $this->actingAs(User::factory()->tutor()->withoutMfa()->create())->get('/tutor')->assertRedirect();
        $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk();
    }

    public function test_email_codes_are_only_a_recovery_route_after_the_app_is_set_up(): void
    {
        $provider = EmailRecoveryAuthentication::make();

        $emailOnly = User::factory()->admin()->withoutMfa()->create();
        $emailOnly->toggleEmailAuthentication(true);
        $this->assertFalse($provider->isEnabled($emailOnly), 'email alone never counts as MFA');

        $both = User::factory()->admin()->create();
        $both->toggleEmailAuthentication(true);
        $this->assertTrue($provider->isEnabled($both));
    }
}
