<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ChildProfile;
use App\Services\ConsentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Parent consent for a child profile: status, give (needs a confirmed email) and withdraw. */
class ConsentController extends Controller
{
    public function show(ChildProfile $child, ConsentService $consents): JsonResponse
    {
        Gate::authorize('view', $child);

        return response()->json(['data' => $consents->status($child)]);
    }

    public function store(Request $request, ChildProfile $child, ConsentService $consents): JsonResponse
    {
        Gate::authorize('update', $child);

        $data = $request->validate([
            'policy_version' => ['required', Rule::in([config('lisan.consent.version')])],
            'guardian_declaration' => ['accepted'],
            'special_category_notice' => ['accepted'],
        ]);

        if (! $request->user()->hasVerifiedEmail()) {
            return response()->json(['message' => __('Confirm your email address before giving consent.'), 'code' => 'email_unverified'], 403);
        }

        $consents->give($child, $request->user(), $data['policy_version']);

        return response()->json(['data' => $consents->status($child->refresh())], 201);
    }

    public function destroy(ChildProfile $child, ConsentService $consents): JsonResponse
    {
        Gate::authorize('update', $child);
        $consents->withdraw($child);

        return response()->json(['data' => $consents->status($child->refresh())]);
    }
}
