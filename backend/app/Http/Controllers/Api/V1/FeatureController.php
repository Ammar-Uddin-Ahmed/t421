<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AppProfile;
use App\Services\Features;
use Illuminate\Http\JsonResponse;

/**
 * Effective server flags for the calling app (X-Lisan-App header, else the server's app). Public: values are not secret.
 * The mobile apps show a flagged screen only when both this value and their build-time flag are on.
 */
class FeatureController extends Controller
{
    public function __invoke(Features $features, AppProfile $profile): JsonResponse
    {
        return response()->json(['data' => ['app' => $profile->key(), 'flags' => $features->all()]]);
    }
}
