<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Factories\UserFactory;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * Only admins may sign in to the admin panel, and only tutors to the tutor panel;
 * everyone else gets a friendly access-denied page with a "switch account" action.
 */
class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_sees_switch_account_page_on_both_panels(): void
    {
        $student = User::factory()->student()->create(['email' => 'learner@example.com']);

        $this->actingAs($student)->get('/admin')
            ->assertForbidden()
            ->assertSee('The admin panel is for administrators only')
            ->assertSee('learner@example.com')
            ->assertSee('Sign out and switch account');

        $this->actingAs($student)->get('/tutor')
            ->assertForbidden()
            ->assertSee('The tutor portal is for tutors only');
    }

    public function test_tutor_can_open_tutor_panel_but_not_admin_panel(): void
    {
        $tutor = User::factory()->tutor()->create();

        $this->actingAs($tutor)->get('/tutor')->assertSuccessful();
        $this->actingAs($tutor)->get('/admin')->assertForbidden()->assertSee('Sign out and switch account');
    }

    public function test_admin_can_open_admin_panel_but_not_tutor_panel(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin')->assertSuccessful();
        $this->actingAs($admin)->get('/tutor')->assertForbidden()->assertSee('The tutor portal is for tutors only');
    }

    public function test_admin_credentials_are_rejected_on_the_tutor_login(): void
    {
        User::factory()->admin()->create(['email' => 'boss@example.com']);
        Filament::setCurrentPanel('tutor');

        Livewire::test(Login::class)
            ->fillForm(['email' => 'boss@example.com', 'password' => 'password'])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }

    public function test_tutor_and_student_credentials_are_rejected_on_the_admin_login(): void
    {
        User::factory()->tutor()->create(['email' => 'teacher@example.com']);
        User::factory()->student()->create(['email' => 'learner@example.com']);
        Filament::setCurrentPanel('admin');

        foreach (['teacher@example.com', 'learner@example.com'] as $email) {
            Livewire::test(Login::class)
                ->fillForm(['email' => $email, 'password' => 'password'])
                ->call('authenticate')
                ->assertHasFormErrors(['email']);
        }

        $this->assertGuest();
    }

    public function test_tutor_login_ignores_a_stale_intended_url_from_another_panel(): void
    {
        User::factory()->tutor()->create(['email' => 'teacher@example.com']);
        Filament::setCurrentPanel('tutor');
        session()->put('url.intended', url('/admin'));

        Livewire::test(Login::class)
            ->fillForm(['email' => 'teacher@example.com', 'password' => 'password'])
            ->call('authenticate')
            ->set('data.multiFactor.app.code', $this->currentStaffCode())
            ->call('authenticate')
            ->assertRedirect(url('/tutor'));
    }

    public function test_tutor_login_keeps_an_intended_url_inside_the_tutor_panel(): void
    {
        User::factory()->tutor()->create(['email' => 'teacher@example.com']);
        Filament::setCurrentPanel('tutor');
        session()->put('url.intended', url('/tutor/chat'));

        Livewire::test(Login::class)
            ->fillForm(['email' => 'teacher@example.com', 'password' => 'password'])
            ->call('authenticate')
            ->set('data.multiFactor.app.code', $this->currentStaffCode())
            ->call('authenticate')
            ->assertRedirect(url('/tutor/chat'));
    }

    public function test_inactive_staff_are_denied(): void
    {
        $admin = User::factory()->admin()->create(['is_active' => false]);

        $this->actingAs($admin)->get('/admin')->assertForbidden();
    }

    public function test_switch_account_signs_out_and_lands_on_the_panel_login(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->post('/logout', ['panel' => 'admin'])
            ->assertRedirect(route('filament.admin.auth.login'));
        $this->assertGuest();
    }

    public function test_student_portal_login_accepts_students(): void
    {
        User::factory()->student()->create(['email' => 'learner@example.com']);

        $this->post('/login', ['email' => 'learner@example.com', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_student_portal_login_rejects_admins_and_tutors(): void
    {
        User::factory()->admin()->create(['email' => 'boss@example.com']);
        User::factory()->tutor()->create(['email' => 'teacher@example.com']);

        foreach (['boss@example.com', 'teacher@example.com'] as $email) {
            $this->from('/login')->post('/login', ['email' => $email, 'password' => 'password'])
                ->assertRedirect('/login')
                ->assertSessionHasErrors(['email' => __('auth.failed')]);
            $this->assertGuest();
        }
    }

    public function test_mobile_api_login_rejects_admins_and_tutors(): void
    {
        User::factory()->admin()->create(['email' => 'boss@example.com']);
        User::factory()->tutor()->create(['email' => 'teacher@example.com']);
        User::factory()->student()->create(['email' => 'learner@example.com']);

        foreach (['boss@example.com', 'teacher@example.com'] as $email) {
            $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => 'password'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('email');
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'learner@example.com', 'password' => 'password'])
            ->assertSuccessful()
            ->assertJsonStructure(['token']);
    }

    public function test_logout_ignores_unknown_panel_values(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->post('/logout', ['panel' => 'https://evil.example'])
            ->assertRedirect(route('home'));
    }

    /** The authenticator code for factory staff (D-2: staff sign-in needs MFA). */
    private function currentStaffCode(): string
    {
        return (new Google2FA)->getCurrentOtp(UserFactory::TEST_MFA_SECRET);
    }
}
