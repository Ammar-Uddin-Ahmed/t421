<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

/** F-100: the devices signed in to this account (one API token each), signing one out, or signing out everywhere. */
class DeviceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $current = $request->user()->currentAccessToken();

        return response()->json(['data' => $request->user()->tokens()->latest('id')->get()->map(fn (PersonalAccessToken $token): array => [
            'id' => $token->id,
            'name' => $token->name,
            'last_used_at' => $token->last_used_at?->toIso8601String(),
            'created_at' => $token->created_at?->toIso8601String(),
            'expires_at' => $token->expires_at?->toIso8601String() ?? $token->created_at?->addMinutes((int) config('sanctum.expiration'))->toIso8601String(),
            'is_current' => $current instanceof PersonalAccessToken && $current->id === $token->id,
        ])->values()]);
    }

    public function destroy(Request $request, int $device): JsonResponse
    {
        $deleted = $request->user()->tokens()->whereKey($device)->delete();
        abort_if($deleted === 0, 404);

        return response()->json(['message' => __('That device has been signed out.')]);
    }

    /** Sign out every device, this one included, and every web session. */
    public function destroyAll(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->tokens()->delete();
        DB::table('sessions')->where('user_id', $user->id)->delete();

        return response()->json(['message' => __('You have been signed out on every device.')]);
    }
}
