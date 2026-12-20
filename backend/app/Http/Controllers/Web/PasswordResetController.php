<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\PasswordResetService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/** Forgot / reset password pages on both websites (learners and parents). */
class PasswordResetController extends Controller
{
    public function __construct(private PasswordResetService $resets) {}

    public function showForgot(): View
    {
        return view('auth.forgot-password');
    }

    /** Always the same answer, whether or not the email has an account. */
    public function forgot(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190']]);
        $this->resets->requestLink($data['email']);

        return back()->with('status', __('If that email has an account, we have sent a link to reset the password.'));
    }

    public function showReset(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email', '')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:200'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $this->resets->reset($data);

        return redirect()->route('login')->with('status', __('Your password has been changed. Please log in again on every device.'));
    }
}
