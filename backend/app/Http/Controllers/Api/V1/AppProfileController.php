<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AppProfile;
use Illuminate\Http\JsonResponse;

/** Which branded app (Lisan Pro, Lisan Quran or combined) this server is configured for. Public, no data. */
class AppProfileController extends Controller
{
    public function __invoke(AppProfile $profile): JsonResponse
    {
        return response()->json(['data' => $profile->toArray()]);
    }
}
