<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Scholarship;
use App\Services\ScholarshipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** F-098 for the apps: the learner's scholarship requests, a new request for a course, and withdrawing one. */
class ScholarshipController extends Controller
{
    public function __construct(private ScholarshipService $scholarships) {}

    public function index(Request $request): JsonResponse
    {
        $rows = Scholarship::with('course')->where('user_id', $request->user()->id)->latest()->get();

        return response()->json(['data' => $rows->map(fn (Scholarship $s): array => $this->present($s))->all()]);
    }

    public function store(Request $request, Course $course): JsonResponse
    {
        abort_unless($course->is_published, 404);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:600']]);
        $scholarship = $this->scholarships->apply($request->user(), $course, $data['reason'] ?? null);

        return response()->json(['data' => $this->present($scholarship->load('course'))], 201);
    }

    public function withdraw(Request $request, Scholarship $scholarship): JsonResponse
    {
        $this->scholarships->withdraw($scholarship, $request->user());

        return response()->json(['data' => $this->present($scholarship->load('course'))]);
    }

    /** @return array<string, mixed> */
    private function present(Scholarship $s): array
    {
        return [
            'id' => $s->id,
            'course_slug' => $s->course->slug,
            'course_title' => $s->course->tr('title'),
            'status' => $s->status,
            'percent' => $s->percent,
            // The reason the administrator gives is shown only when a request is declined.
            'decision_note' => $s->status === Scholarship::DECLINED ? $s->decision_note : null,
            'created_at' => $s->created_at?->toIso8601String(),
        ];
    }
}
