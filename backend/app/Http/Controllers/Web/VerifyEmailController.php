<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Opens from the confirmation email. The signed URL (checked by the `signed` middleware) proves the link is ours;
 * the hash proves it belongs to this address. No login is needed, so it also works when the link is opened on
 * another device than the app.
 */
class VerifyEmailController extends Controller
{
    public function __invoke(Request $request, int $id, string $hash): View
    {
        $user = User::findOrFail($id);

        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return view('auth.email-verified');
    }
}
