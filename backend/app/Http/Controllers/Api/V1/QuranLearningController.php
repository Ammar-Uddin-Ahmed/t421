<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\QuranStudyService;
use App\Support\Makharij;
use App\Support\Qaida;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Qaida (F-013) and makharij (F-015) behind the qaida flag; duas and adhkar (F-023) behind duas_adhkar. */
class QuranLearningController extends Controller
{
    public function qaida(): JsonResponse
    {
        return response()->json(['data' => Qaida::lessons()]);
    }

    public function makharij(): JsonResponse
    {
        return response()->json(['data' => [...Makharij::diagram(), 'media_available' => false]]);
    }

    public function adhkar(Request $request, QuranStudyService $study): JsonResponse
    {
        $items = $study->adhkar($request->user());

        return response()->json(['data' => $items, 'available' => $items !== []]);
    }
}
