<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Enrollment;
use App\Services\AssignmentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Assignments for learners on the web (F-070). Tutors set and grade them in the tutor panel. */
class AssignmentController extends Controller
{
    public function show(Request $request, Enrollment $enrollment, Assignment $assignment, AssignmentService $assignments): View
    {
        $this->authorizeFor($request, $enrollment, $assignment, $assignments);

        return view('learn.assignment', [
            'enrollment' => $enrollment->load('course'),
            'assignment' => $assignment,
            'submission' => $assignment->submissions()->where('user_id', $request->user()->id)->first(),
        ]);
    }

    public function submit(Request $request, Enrollment $enrollment, Assignment $assignment, AssignmentService $assignments): RedirectResponse
    {
        $this->authorizeFor($request, $enrollment, $assignment, $assignments);
        $data = $request->validate(['body' => ['required', 'string', 'max:10000']]);

        $assignments->submit($request->user(), $assignment, $data['body']);

        return redirect()->route('learn.assignment', [$enrollment, $assignment])->with('status', __('Your answer has been handed in.'));
    }

    /** The learner's own active enrollment, and an assignment of that enrollment's cohort; anything else is a 404. */
    private function authorizeFor(Request $request, Enrollment $enrollment, Assignment $assignment, AssignmentService $assignments): void
    {
        abort_unless($enrollment->user_id === $request->user()->id && $enrollment->isActive(), 404);
        abort_unless($assignment->cohort_id === $enrollment->cohort_id && $assignments->canSee($request->user(), $assignment), 404);
    }
}
