<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\PasswordResetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/** Forgot / reset password for the mobile apps. The emailed link opens the website's reset page. */
class PasswordResetController extends Controller
{
    public function __construct(private PasswordResetService $resets) {}

    /** Always the same answer, whether or not the email has an account. */
    public function forgot(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190']]);
        $this->resets->requestLink($data['email']);

        return response()->json(['message' => __('If that email has an account, we have sent a link to reset the password.')]);
    }

    public function reset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:200'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $this->resets->reset($data);

        return response()->json(['message' => __('Your password has been changed. Please log in again on every device.')]);
    }
}
