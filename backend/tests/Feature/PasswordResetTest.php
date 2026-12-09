<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PasswordResetService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/** Password reset for learners and parents on both websites and the API (F-100). */
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const GENERIC = 'If that email has an account, we have sent a link to reset the password.';

    private function capturedToken(User $user): string
    {
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $n) use (&$token): bool {
            $token = $n->token;

            return true;
        });

        return (string) $token;
    }

    public function test_the_same_answer_is_given_for_known_unknown_and_staff_emails(): void
    {
        Notification::fake();
        $learner = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();
        $inactive = User::factory()->student()->create(['is_active' => false]);

        foreach ([$learner->email, 'nobody@example.test', $admin->email, $inactive->email] as $email) {
            $this->postJson('/api/v1/auth/forgot-password', ['email' => $email])->assertOk()->assertExactJson(['message' => self::GENERIC]);
        }
        // The website gives the same answer too (one request: the per-address limit is 5 a minute).
        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'nobody@example.test'])->assertRedirect('/forgot-password')->assertSessionHas('status', self::GENERIC);

        Notification::assertSentTo($learner, ResetPassword::class);
        Notification::assertNotSentTo($admin, ResetPassword::class);
        Notification::assertNotSentTo($inactive, ResetPassword::class);
    }

    public function test_reset_changes_the_password_and_signs_out_everywhere(): void
    {
        Notification::fake();
        $user = User::factory()->parent()->create(['password' => Hash::make('old-password-1')]);
        $user->createToken('phone');
        $user->createToken('tablet');
        DB::table('sessions')->insert(['id' => 'sess-1', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $oldRemember = $user->remember_token;

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email]);
        $token = $this->capturedToken($user);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token, 'email' => $user->email, 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1',
        ])->assertOk();

        $user->refresh();
        $this->assertTrue(Hash::check('new-password-1', $user->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertNotSame($oldRemember, $user->remember_token);
    }

    public function test_a_token_works_only_once(): void
    {
        Notification::fake();
        $user = User::factory()->student()->create();
        $this->post('/forgot-password', ['email' => $user->email]);
        $token = $this->capturedToken($user);
        $payload = ['token' => $token, 'email' => $user->email, 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'];

        $this->post('/reset-password', $payload)->assertRedirect(route('login'));
        $this->from('/reset-password/'.$token)->post('/reset-password', [...$payload, 'password' => 'other-pass-2', 'password_confirmation' => 'other-pass-2'])
            ->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('new-password-1', $user->fresh()->password));
    }

    public function test_an_expired_or_forged_token_is_refused(): void
    {
        Notification::fake();
        $user = User::factory()->student()->create(['password' => Hash::make('old-password-1')]);
        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email]);
        $token = $this->capturedToken($user);
        $payload = ['email' => $user->email, 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'];

        $this->postJson('/api/v1/auth/reset-password', [...$payload, 'token' => 'forged-token'])->assertUnprocessable();

        $this->travel(61)->minutes();
        $this->postJson('/api/v1/auth/reset-password', [...$payload, 'token' => $token])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertTrue(Hash::check('old-password-1', $user->fresh()->password));
    }

    public function test_tokens_are_stored_hashed(): void
    {
        Notification::fake();
        $user = User::factory()->student()->create();
        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email]);
        $token = $this->capturedToken($user);

        $stored = DB::table('password_reset_tokens')->where('email', $user->email)->value('token');
        $this->assertNotSame($token, $stored);
        $this->assertTrue(Hash::check($token, $stored));
    }

    public function test_requests_are_limited_per_email_and_per_address(): void
    {
        Notification::fake();
        $user = User::factory()->student()->create();

        for ($i = 0; $i < PasswordResetService::EMAIL_LIMIT + 2; $i++) {
            app(PasswordResetService::class)->requestLink($user->email);
            Password::broker()->getRepository()->delete($user); // remove the broker's 60 s throttle to isolate the per-email limit
        }
        Notification::assertSentToTimes($user, ResetPassword::class, PasswordResetService::EMAIL_LIMIT);

        RateLimiter::clear('password-reset:'.sha1($user->email));
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/forgot-password', ['email' => "probe{$i}@example.test"])->assertOk();
        }
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'probe6@example.test'])->assertTooManyRequests();
    }

    public function test_pages_and_email_work_in_arabic_on_each_site(): void
    {
        config(['lisan.app_hosts' => ['quran' => ['quran.lisan.test'], 'pro' => ['pro.lisan.test']]]);
        $this->get('http://quran.lisan.test/forgot-password?lang=ar')->assertOk()->assertSee('dir="rtl"', false)->assertSee('نسيت كلمة المرور؟');
        $this->get('http://pro.lisan.test/reset-password/abc?email=a%40b.test&lang=en')->assertOk()->assertSee('Choose a new password');
        $this->get('http://pro.lisan.test/login')->assertSee(route('password.request'), false);

        $user = User::factory()->student()->create(['locale' => 'ar']);
        App::setLocale('ar');
        $html = (string) (new ResetPassword('tok'))->toMail($user)->render();
        $this->assertStringContainsString('اختر كلمة مرور جديدة', $html);
        $this->assertStringContainsString('reset-password/tok', $html);
    }
}
