<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\TranscriptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TranscriptController extends Controller
{
    public function __invoke(Request $request, TranscriptService $transcripts): JsonResponse
    {
        return response()->json(['data' => $transcripts->forUser($request->user())]);
    }
}
