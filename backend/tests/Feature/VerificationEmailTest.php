<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * The confirmation email: sent on parent sign-up, branded for the site, in the user's language, and its link verifies.
 */
class VerificationEmailTest extends TestCase
{
    use RefreshDatabase;

    /** These tests cover the parent flow itself, so they run with its gate open; the shipped default is off (G-2). */
    protected function setUp(): void
    {
        parent::setUp();
        config(['lisan.features.parent_registration' => true]);
    }

    public function test_parent_sign_up_sends_a_branded_email_whose_link_verifies_the_account(): void
    {
        Notification::fake();
        config(['lisan.app_hosts' => ['quran' => ['quran.lisan.test'], 'pro' => []]]);

        $this->post('http://quran.lisan.test/register/parent', [
            'name' => 'Test Parent', 'email' => 'parent.mail@example.test',
            'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
        ])->assertRedirect();

        $user = User::where('email', 'parent.mail@example.test')->firstOrFail();
        $this->assertFalse($user->hasVerifiedEmail());

        $url = null;
        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user, &$url): bool {
            $mail = $notification->toMail($user);
            $url = $mail->actionUrl;

            return $mail->subject === 'Confirm your email for Lisan Quran' && $mail->actionText === 'Confirm my email';
        });

        $this->assertStringStartsWith('http://quran.lisan.test/email/verify/', $url);

        auth()->logout();
        $this->get($url)->assertOk();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_email_is_written_in_the_users_language(): void
    {
        $user = User::factory()->create(['locale' => 'ar', 'role' => 'parent', 'email_verified_at' => null]);

        $this->assertSame('ar', $user->preferredLocale());

        Notification::fake();
        $user->sendEmailVerificationNotification();
        Notification::assertSentTo($user, VerifyEmail::class, fn (VerifyEmail $notification, array $channels, object $notifiable, ?string $locale): bool => $locale === 'ar');

        App::setLocale('ar');
        $html = (string) (new VerifyEmail)->toMail($user)->render();
        $this->assertStringContainsString('تأكيد بريدي الإلكتروني', $html);
        $this->assertStringContainsString('تنتهي صلاحية هذا الرابط خلال 60 دقيقة.', $html);
    }

    public function test_a_tampered_link_is_rejected(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $this->get("/email/verify/{$user->id}/".sha1($user->email).'?signature=forged')->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }
}
