<?php

namespace Tests\Feature;

use App\Http\Middleware\EnforceStaffSessionLimits;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffSessionLimitsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_active_admin_stays_signed_in(): void
    {
        $this->actingAs($this->admin())->get('/admin')->assertSuccessful();
        $this->travel(29)->minutes();
        $this->get('/admin')->assertSuccessful();
        $this->assertAuthenticated();
    }

    public function test_admin_is_signed_out_after_30_idle_minutes(): void
    {
        $this->actingAs($this->admin())->get('/admin')->assertSuccessful();
        $this->travel(31)->minutes();

        $this->get('/admin')->assertRedirect();
        $this->assertGuest();
    }

    public function test_tutor_is_signed_out_after_8_hours_even_when_active(): void
    {
        $this->actingAs(User::factory()->tutor()->create())->get('/tutor')->assertSuccessful();
        for ($i = 0; $i < 17; $i++) {
            $this->travel(29)->minutes();
            $this->get('/tutor');
        }

        $this->assertGuest();
    }

    public function test_limits_are_shorter_than_parent_tokens(): void
    {
        $this->assertSame(30, config('lisan.staff_session.idle_minutes'));
        $this->assertSame(8, config('lisan.staff_session.absolute_hours'));
        $this->assertLessThan((int) config('sanctum.expiration'), 8 * 60);
        $this->assertNotEmpty(EnforceStaffSessionLimits::LOGIN_AT);
    }
}
