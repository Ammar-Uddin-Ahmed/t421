<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Enrollment;
use App\Services\AssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Assignments for the mobile apps (F-070). */
class AssignmentController extends Controller
{
    public function index(Request $request, Enrollment $enrollment): JsonResponse
    {
        abort_unless($enrollment->user_id === $request->user()->id && $enrollment->isActive(), 404);

        $assignments = $enrollment->cohort->assignments()->published()
            ->with(['submissions' => fn ($q) => $q->where('user_id', $request->user()->id)])
            ->get();

        return response()->json(['data' => $assignments->map(fn (Assignment $a) => $this->payload($a, $a->submissions->first()))]);
    }

    public function submit(Request $request, Assignment $assignment, AssignmentService $assignments): JsonResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:10000']]);
        $submission = $assignments->submit($request->user(), $assignment, $data['body']);

        return response()->json(['data' => $this->payload($assignment, $submission)]);
    }

    /** @return array<string, mixed> */
    private function payload(Assignment $assignment, ?AssignmentSubmission $submission): array
    {
        return [
            'id' => $assignment->id,
            'title' => $assignment->title,
            'instructions' => $assignment->instructions,
            'due_at' => $assignment->due_at?->toIso8601String(),
            'max_score' => $assignment->max_score,
            'submission' => $submission ? [
                'body' => $submission->body,
                'submitted_at' => $submission->submitted_at->toIso8601String(),
                'score' => $submission->score,
                'feedback' => $submission->feedback,
                'graded_at' => $submission->graded_at?->toIso8601String(),
            ] : null,
        ];
    }
}
