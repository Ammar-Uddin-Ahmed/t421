<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Services\OfflinePackService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Offline packs for the apps (F-096): the list, one pack, and the sync of progress made offline. Behind offline_packs. */
class OfflinePackController extends Controller
{
    public function __construct(private OfflinePackService $packs) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->packs->available($request->user())]);
    }

    public function show(Request $request, Enrollment $enrollment): JsonResponse
    {
        $pack = $this->packs->pack($request->user(), $enrollment);
        abort_if($pack['size_bytes'] > OfflinePackService::MAX_PACK_BYTES, 413, __('This course is too large to keep offline.'));

        return response()->json(['data' => $pack]);
    }

    public function sync(Request $request): JsonResponse
    {
        $data = $request->validate([
            'events' => ['required', 'array', 'max:'.OfflinePackService::MAX_EVENTS],
            'events.*.id' => ['required', 'uuid'],
            'events.*.type' => ['required', 'string', 'max:40'],
            'events.*.enrollment_id' => ['nullable', 'integer'],
            'events.*.lesson_id' => ['nullable', 'integer'],
            'events.*.occurred_at' => ['nullable', 'date'],
        ]);

        return response()->json(['data' => $this->packs->sync($request->user(), $data['events'])]);
    }
}
