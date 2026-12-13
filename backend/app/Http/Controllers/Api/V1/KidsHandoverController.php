<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\ChildProfile;
use App\Services\KidsHandoverService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Kids hand-over in the apps: the parent's device switches to the child, and back with the parent's password. The
 * device only ever holds one token: the parent's is revoked on hand-over and a new one is issued on the way back.
 */
class KidsHandoverController extends Controller
{
    public function __construct(private KidsHandoverService $handover) {}

    public function start(Request $request, ChildProfile $child): JsonResponse
    {
        Gate::authorize('view', $child);
        $learner = $this->handover->start($request->user(), $child);
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'token' => $learner->createToken('kids-handover')->plainTextToken,
            'user' => new UserResource($learner->load('studentProfile')),
        ]);
    }

    public function exit(Request $request): JsonResponse
    {
        $data = $request->validate(['password' => ['required', 'string', 'max:200']]);
        $guardian = $this->handover->exit($request->user(), $data['password']);
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'token' => $guardian->createToken('app')->plainTextToken,
            'user' => new UserResource($guardian->load('studentProfile')),
        ]);
    }
}
