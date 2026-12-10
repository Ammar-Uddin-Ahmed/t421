<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AgeBand;
use App\Http\Controllers\Controller;
use App\Http\Resources\ChildProfileResource;
use App\Models\ChildProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use App\Support\Locales;
use Illuminate\Validation\Rule;

/** A parent's child profiles. Every action is authorised by ChildProfilePolicy (guardian only). */
class ChildController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', ChildProfile::class);

        return ChildProfileResource::collection($request->user()->children()->orderBy('id')->get());
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', ChildProfile::class);

        $data = $request->validate([
            'nickname' => ['required', 'string', 'max:30'],
            'age_band' => ['required', Rule::in(AgeBand::childValues())],
            'locale' => ['nullable', Rule::in(Locales::offered())],
        ]);

        $child = $request->user()->children()->create($data);

        return (new ChildProfileResource($child))->response()->setStatusCode(201);
    }

    public function show(ChildProfile $child): ChildProfileResource
    {
        Gate::authorize('view', $child);

        return new ChildProfileResource($child);
    }

    public function update(Request $request, ChildProfile $child): ChildProfileResource
    {
        Gate::authorize('update', $child);

        $data = $request->validate([
            'nickname' => ['sometimes', 'string', 'max:30'],
            'age_band' => ['sometimes', Rule::in(AgeBand::childValues())],
            'locale' => ['sometimes', Rule::in(Locales::offered())],
        ]);
        $child->update($data);

        return new ChildProfileResource($child->refresh());
    }

    public function destroy(ChildProfile $child): JsonResponse
    {
        Gate::authorize('delete', $child);
        $child->delete();

        return response()->json(['message' => 'Child profile deleted']);
    }
}
