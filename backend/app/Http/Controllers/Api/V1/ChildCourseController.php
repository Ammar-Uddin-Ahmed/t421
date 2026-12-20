<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ChildProfile;
use App\Services\ChildCourseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * A parent adds a course for their child (apps): the child's courses and this app's courses with the groups the child
 * can join. The app then creates the order with POST /orders and child_id, and pays at the usual checkout.
 */
class ChildCourseController extends Controller
{
    public function __construct(private ChildCourseService $courses) {}

    public function index(ChildProfile $child): JsonResponse
    {
        Gate::authorize('view', $child);
        $canAdd = $this->courses->canAdd($child);

        return response()->json(['data' => [
            'can_add' => $canAdd,
            'enrolled' => $this->courses->enrolled($child),
            'available' => $canAdd ? $this->courses->available($child) : [],
        ]]);
    }
}
