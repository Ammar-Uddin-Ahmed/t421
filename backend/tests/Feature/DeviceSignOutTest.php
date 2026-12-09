<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

/** F-100: list signed-in devices, sign one out, or sign out everywhere (API and web). */
class DeviceSignOutTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_lists_their_devices_and_signs_one_out(): void
    {
        $user = User::factory()->student()->create();
        $phone = $user->createToken('phone');
        $tablet = $user->createToken('tablet');
        User::factory()->student()->create()->createToken('someone else');

        $this->withToken($phone->plainTextToken)->getJson('/api/v1/me/devices')
            ->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'tablet')
            ->assertJsonPath('data.1.is_current', true);

        $this->withToken($phone->plainTextToken)->deleteJson("/api/v1/me/devices/{$tablet->accessToken->id}")->assertOk();
        $this->assertNull(PersonalAccessToken::find($tablet->accessToken->id));
    }

    public function test_a_user_cannot_sign_out_someone_elses_device(): void
    {
        $user = User::factory()->student()->create();
        $other = User::factory()->student()->create()->createToken('other');

        $this->actingAs($user, 'sanctum')->deleteJson("/api/v1/me/devices/{$other->accessToken->id}")->assertNotFound();
        $this->assertNotNull(PersonalAccessToken::find($other->accessToken->id));
    }

    public function test_sign_out_everywhere_from_the_app_ends_tokens_and_web_sessions(): void
    {
        $user = User::factory()->parent()->create();
        $phone = $user->createToken('phone');
        $user->createToken('tablet');
        DB::table('sessions')->insert(['id' => 'web-1', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->withToken($phone->plainTextToken)->postJson('/api/v1/auth/logout-everywhere')->assertOk();

        $this->assertSame(0, $user->tokens()->count());
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    }

    public function test_sign_out_everywhere_from_the_website_in_both_languages(): void
    {
        $user = User::factory()->student()->create();
        $user->createToken('phone');

        $this->actingAs($user)->get('/account?lang=ar')->assertOk()->assertSee('تسجيل الخروج من جميع الأجهزة');
        $this->actingAs($user)->post('/account/sign-out-everywhere')->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame(0, $user->tokens()->count());
    }
}
