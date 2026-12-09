<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Password reset for learner and parent accounts (web and API share this).
 *
 * - Tokens come from Laravel's broker: stored hashed, valid for auth.passwords.users.expire minutes (60), deleted on use
 *   (single use), and at most one new link per account per throttle window (60 s).
 * - No account enumeration: requestLink() gives the same answer for unknown emails, staff accounts, inactive accounts,
 *   throttled requests and real ones. Staff reset through an administrator, not by email.
 * - Per-email limit on top of the per-IP route throttle: 3 links per 15 minutes; extra requests are silently dropped.
 * - A successful reset signs the user out everywhere: API tokens deleted, web sessions deleted, remember token rotated.
 */
class PasswordResetService
{
    public const EMAIL_LIMIT = 3;

    public const EMAIL_WINDOW_SECONDS = 900;

    public function requestLink(string $email): void
    {
        $email = Str::lower(trim($email));
        $key = 'password-reset:'.sha1($email);

        if (RateLimiter::tooManyAttempts($key, self::EMAIL_LIMIT)) {
            return;
        }
        RateLimiter::hit($key, self::EMAIL_WINDOW_SECONDS);

        $user = User::query()->where('email', $email)->first();
        if (! $user || ! $user->is_active || ! in_array($user->role, [UserRole::Student, UserRole::Parent], true)) {
            return;
        }

        Password::broker()->sendResetLink(['email' => $user->email]);
    }

    /**
     * @param  array{token: string, email: string, password: string}  $input
     *
     * @throws ValidationException when the link is invalid, used or expired
     */
    public function reset(array $input): User
    {
        $resetUser = null;

        $status = Password::broker()->reset(
            ['email' => Str::lower(trim($input['email'])), 'token' => $input['token'], 'password' => $input['password']],
            function (User $user, string $password) use (&$resetUser): void {
                DB::transaction(function () use ($user, $password): void {
                    $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
                    $user->tokens()->delete();
                    DB::table('sessions')->where('user_id', $user->id)->delete();
                });
                event(new PasswordReset($user));
                $resetUser = $user;
            },
        );

        if ($status !== Password::PASSWORD_RESET || ! $resetUser instanceof User) {
            throw ValidationException::withMessages(['email' => __('This reset link is invalid or has expired. Please ask for a new one.')]);
        }

        return $resetUser;
    }
}
