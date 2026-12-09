<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\LearnerType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'locale' => ['nullable', Rule::in(config('lisan.locales'))],
            'learner_type' => ['nullable', Rule::enum(LearnerType::class)],
            'preferred_track_id' => ['nullable', 'exists:tracks,id'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => UserRole::Student,
                'locale' => $data['locale'] ?? app()->getLocale(),
            ]);

            $user->studentProfile()->create([
                'learner_type' => $data['learner_type'] ?? LearnerType::General,
                'preferred_track_id' => $data['preferred_track_id'] ?? null,
            ]);

            return $user;
        });

        return $this->tokenResponse($user, $data['device_name'] ?? 'mobile', 201);
    }

    /** A parent or guardian account. Children never get an account: they are profiles under this one. */
    public function registerParent(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'locale' => ['nullable', Rule::in(config('lisan.locales'))],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => UserRole::Parent,
            'locale' => $data['locale'] ?? app()->getLocale(),
        ]);

        $user->sendEmailVerificationNotification();

        return $this->tokenResponse($user, $data['device_name'] ?? 'mobile', 201);
    }

    public function resendVerification(Request $request): JsonResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return response()->json(['message' => 'ok']);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', $data['email'])->first();

        // The mobile app is for learners and parents; staff accounts are rejected with the same generic error.
        if (! $user || ! Hash::check($data['password'], $user->password) || ! $user->is_active || ! ($user->isStudent() || $user->isParent())) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $user->update(['last_login_at' => now()]);

        return $this->tokenResponse($user, $data['device_name'] ?? 'mobile');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out']);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('studentProfile'));
    }

    public function update(Request $request): UserResource
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'locale' => ['sometimes', Rule::in(config('lisan.locales'))],
            'timezone' => ['sometimes', 'timezone'],
            'country' => ['sometimes', 'nullable', 'string', 'size:2'],
            'learner_type' => ['sometimes', Rule::enum(LearnerType::class)],
            'preferred_track_id' => ['sometimes', 'nullable', 'exists:tracks,id'],
            'arabic_level' => ['sometimes', Rule::in(['beginner', 'intermediate', 'advanced'])],
            'dialect_id' => ['sometimes', 'nullable', Rule::exists('dialects', 'id')->where('is_active', true)],
            'show_on_leaderboard' => ['sometimes', 'boolean'],
            'company_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'institute_name' => ['sometimes', 'nullable', 'string', 'max:150'],
        ]);

        $profileKeys = ['learner_type', 'preferred_track_id', 'arabic_level', 'dialect_id', 'show_on_leaderboard', 'company_name', 'institute_name'];
        $user->update(collect($data)->except($profileKeys)->all());

        $profile = collect($data)->only($profileKeys)->all();
        if ($profile !== []) {
            $user->studentProfile()->updateOrCreate(['user_id' => $user->id], $profile);
        }

        return new UserResource($user->refresh()->load('studentProfile'));
    }

    /** Preferences the learner owns. The teacher gender preference is private and only ever returned to its owner. */
    public function settings(Request $request): UserResource
    {
        $data = $request->validate([
            'quiet_mode' => ['sometimes', 'boolean'],
            'grace_days_enabled' => ['sometimes', 'boolean'],
            'teacher_gender_preference' => ['sometimes', Rule::in(['any', 'women', 'men'])],
            'daily_goal' => ['sometimes', 'integer', 'between:1,20'],
        ]);

        $user = $request->user();
        $user->studentProfile()->updateOrCreate(['user_id' => $user->id], $data);

        return new UserResource($user->refresh()->load('studentProfile'));
    }

    private function tokenResponse(User $user, string $device, int $status = 200): JsonResponse
    {
        return response()->json([
            'token' => $user->createToken($device)->plainTextToken,
            'user' => new UserResource($user->load('studentProfile')),
        ], $status);
    }
}
