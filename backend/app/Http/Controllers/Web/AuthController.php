<?php

namespace App\Http\Controllers\Web;

use App\Enums\LearnerType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Track;
use App\Models\User;
use App\Services\AppProfile;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // This portal is for learners and parents only; staff sign in at /admin/login or /tutor/login.
        if (! Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if (! in_array($request->user()->role, [UserRole::Student, UserRole::Parent], true)) {
            Auth::logout();
            $request->session()->invalidate();

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $request->session()->regenerate();
        $user = $request->user();
        $user->update(['last_login_at' => now()]);
        $request->session()->put('locale', $user->locale);

        return redirect()->intended(route('dashboard'));
    }

    public function showRegisterParent(): View
    {
        return view('auth.register-parent');
    }

    public function registerParent(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([...$data, 'role' => UserRole::Parent, 'locale' => app()->getLocale()]);
        $user->sendEmailVerificationNotification();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('parent.home')->with('status', __('Account created. Please confirm your email address.'));
    }

    /** On the split sites sign-up is locked to that site's track; the combined site offers every active track. */
    public function showRegister(Request $request, AppProfile $profile): View
    {
        $siteTrack = $profile->trackCode();

        return view('auth.register', [
            'tracks' => Track::active()->when($siteTrack, fn ($query, $code) => $query->where('code', $code))->get(),
            'selectedTrack' => $siteTrack ?? $request->query('track'),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'preferred_track_id' => ['required', 'exists:tracks,id'],
            'learner_type' => ['required', Rule::enum(LearnerType::class)],
            'institute_name' => ['nullable', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:150'],
        ]);

        $user = DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => UserRole::Student,
                'locale' => app()->getLocale(),
            ]);

            $user->studentProfile()->create([
                'learner_type' => $data['learner_type'],
                'preferred_track_id' => $data['preferred_track_id'],
                'institute_name' => $data['institute_name'] ?? null,
                'company_name' => $data['company_name'] ?? null,
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        $track = Track::find($data['preferred_track_id']);

        return redirect()->intended(route('tracks.show', $track))
            ->with('status', __('Welcome to Lisan, :name! Choose a course to get started.', ['name' => $user->name]));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // "Switch account" from the panel access-denied page: send the user to that panel's login.
        if (in_array($request->input('panel'), ['admin', 'tutor'], true)) {
            return redirect()->route("filament.{$request->input('panel')}.auth.login");
        }

        return redirect()->route('home');
    }
}
